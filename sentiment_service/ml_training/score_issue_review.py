"""Score the keyword issue-category detector against a manual review.

Inputs come from `php artisan issues:review-sheet`:
  review_sheet.csv  item_id, text, reviewer_a_categories, reviewer_b_categories,
                    final_categories, final_sentiment           (filled by humans)
  answer_key.csv    item_id, source, record_id, rating, system_sentiment,
                    analyzed, system_categories                 (kept from reviewers)

Reports (standard library only):
  1. Per-category precision / recall / F1, end-to-end and for analyzed comments only.
  2. Inter-reviewer agreement (Cohen's kappa) per category.
  3. Negative responses and their star ratings per category (human-confirmed).
  4. How many human-negative comments the sentiment/rating gate never sent to
     category analysis.

Usage:
  python score_issue_review.py --sheet review_sheet.csv --key answer_key.csv [--out report.md]
"""
import argparse
import csv
import importlib.util
import sys
from pathlib import Path

MIN_SUPPORT = 10


def load_valid_categories():
    path = Path(__file__).resolve().parent.parent / 'sentiment_api' / 'issue_categories.py'
    if not path.exists():
        return None
    spec = importlib.util.spec_from_file_location('issue_categories', path)
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return set(module.ISSUE_CATEGORIES)


def parse_categories(value):
    parts = {p.strip().lower() for p in (value or '').replace(',', ';').split(';')}
    parts.discard('')
    parts.discard('none')
    return parts


def read_csv(path):
    with open(path, newline='', encoding='utf-8-sig') as handle:
        return list(csv.DictReader(handle))


def safe_div(a, b):
    return a / b if b else None


def prf(tp, fp, fn):
    precision, recall = safe_div(tp, tp + fp), safe_div(tp, tp + fn)
    f1 = safe_div(2 * precision * recall, precision + recall) if precision is not None and recall is not None and (precision + recall) else None
    return precision, recall, f1


def cohen_kappa(a, b):
    n = len(a)
    if not n:
        return None
    po = sum(x == y for x, y in zip(a, b)) / n
    pa, pb = sum(a) / n, sum(b) / n
    pe = pa * pb + (1 - pa) * (1 - pb)
    return None if pe == 1 else (po - pe) / (1 - pe)


def fmt(value, digits=2):
    return '—' if value is None else f'{value:.{digits}f}'


def score(rows, categories):
    """Per-category confusion counts. rows: dicts with 'gold' and 'system' sets."""
    out = {}
    for category in categories:
        tp = sum(category in r['gold'] and category in r['system'] for r in rows)
        fp = sum(category not in r['gold'] and category in r['system'] for r in rows)
        fn = sum(category in r['gold'] and category not in r['system'] for r in rows)
        p, r_, f1 = prf(tp, fp, fn)
        out[category] = dict(gold=tp + fn, system=tp + fp, tp=tp, fp=fp, fn=fn, precision=p, recall=r_, f1=f1)
    return out


def table_for(title, rows, categories):
    stats = score(rows, categories)
    lines = [f'### {title}', '', f'{len(rows)} comments. Micro = pooled counts; macro = mean over categories with at least one human-labelled case.', '',
             '| Category | Human n | System n | TP | FP | FN | Precision | Recall | F1 | Note |',
             '|---|---:|---:|---:|---:|---:|---:|---:|---:|---|']
    for category in categories:
        s = stats[category]
        if not (s['gold'] or s['system']):
            continue
        note = f'n<{MIN_SUPPORT}: interpret with caution' if s['gold'] < MIN_SUPPORT else ''
        lines.append(f"| {category} | {s['gold']} | {s['system']} | {s['tp']} | {s['fp']} | {s['fn']} | "
                     f"{fmt(s['precision'])} | {fmt(s['recall'])} | {fmt(s['f1'])} | {note} |")
    tp, fp, fn = (sum(s[k] for s in stats.values()) for k in ('tp', 'fp', 'fn'))
    mp, mr, mf = prf(tp, fp, fn)
    supported = [s for s in stats.values() if s['gold']]
    macro = lambda key: safe_div(sum(s[key] or 0 for s in supported), len(supported))
    exact = safe_div(sum(r['gold'] == r['system'] for r in rows), len(rows))
    lines += ['', f'Micro P/R/F1: {fmt(mp)} / {fmt(mr)} / {fmt(mf)}. Macro P/R/F1: {fmt(macro("precision"))} / {fmt(macro("recall"))} / {fmt(macro("f1"))}. '
              f'Exact match on the full category set: {fmt(exact)}.', '']
    return lines, stats


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument('--sheet', required=True)
    ap.add_argument('--key', required=True)
    ap.add_argument('--out', help='Write the markdown report here as well as printing it')
    args = ap.parse_args()

    valid = load_valid_categories()
    sheet = {r['item_id']: r for r in read_csv(args.sheet)}
    key = {r['item_id']: r for r in read_csv(args.key)}

    rows, errors, unreviewed = [], [], 0
    for item_id, k in key.items():
        s = sheet.get(item_id)
        if s is None or not (s.get('final_categories') or '').strip():
            unreviewed += 1
            continue
        gold = parse_categories(s['final_categories'])
        a_raw, b_raw = (s.get('reviewer_a_categories') or '').strip(), (s.get('reviewer_b_categories') or '').strip()
        system = parse_categories(k.get('system_categories'))
        for label_set in (gold, parse_categories(a_raw), parse_categories(b_raw), system):
            unknown = label_set - valid if valid else set()
            if unknown:
                errors.append(f'{item_id}: unknown categories {sorted(unknown)}')
        rating = (k.get('rating') or '').strip()
        sentiment = (s.get('final_sentiment') or '').strip().lower() or (k.get('system_sentiment') or '').strip().lower()
        rows.append(dict(
            id=item_id, source=k['source'], gold=gold, system=system, analyzed=k['analyzed'] == 'yes',
            a=parse_categories(a_raw) if a_raw else None, b=parse_categories(b_raw) if b_raw else None,
            rating=int(rating) if rating.isdigit() else None, human_sentiment=(s.get('final_sentiment') or '').strip().lower(),
            sentiment=sentiment,
        ))
    if errors:
        print('Fix these labels and rerun:\n  ' + '\n  '.join(errors[:30]), file=sys.stderr)
        sys.exit(2)
    if not rows:
        print('No reviewed rows found (final_categories is empty everywhere).', file=sys.stderr)
        sys.exit(2)

    categories = sorted(valid) if valid else sorted({c for r in rows for c in r['gold'] | r['system']})
    lines = ['# Issue-category review report', '',
             f'Reviewed comments: {len(rows)} (not yet reviewed and skipped: {unreviewed}).', '',
             '## 1. Detection accuracy', '']
    end_to_end, e2e_stats = table_for('End-to-end (all reviewed comments, including those the sentiment/rating gate never analyzed)', rows, categories)
    conditional, _ = table_for('Category matcher only (comments the system actually analyzed)', [r for r in rows if r['analyzed']], categories)
    lines += end_to_end + conditional

    lines += ['### Most frequent errors to inspect', '']
    for category in categories:
        fps = [r['id'] for r in rows if category in r['system'] and category not in r['gold']][:8]
        fns = [r['id'] for r in rows if category in r['gold'] and category not in r['system']][:8]
        if fps or fns:
            lines.append(f"- {category}: false positives {', '.join(fps) or '—'}; misses {', '.join(fns) or '—'}")
    lines.append('')

    lines += ['## 2. Reviewer agreement (Cohen\'s kappa)', '']
    both = [r for r in rows if r['a'] is not None and r['b'] is not None]
    if not both:
        lines += ['Reviewer A and B columns are not both filled, so agreement cannot be computed.', '']
    else:
        lines += [f'{len(both)} comments labelled by both reviewers.', '', '| Category | Kappa |', '|---|---:|']
        kappas = []
        for category in categories:
            k = cohen_kappa([category in r['a'] for r in both], [category in r['b'] for r in both])
            if k is not None:
                kappas.append(k)
                lines.append(f'| {category} | {fmt(k)} |')
        lines += ['', f'Mean kappa over categories with variation: {fmt(safe_div(sum(kappas), len(kappas)))}.', '']

    lines += ['## 3. Negative responses and star ratings per category (human-confirmed)', '',
              'Negative = final_sentiment is "negative" (system sentiment if blank). Complaints have no rating. '
              'The sample is stratified, so these counts describe the reviewed sample, not the whole database; '
              'use the diagnostic report for full-database counts.', '',
              '| Category | Negative responses | 1★ | 2★ | 3★ | 4★ | 5★ | Unrated | Mean (rated) |', '|---|---:|---:|---:|---:|---:|---:|---:|---:|']
    for category in categories:
        negatives = [r for r in rows if category in r['gold'] and r['sentiment'] == 'negative']
        if not negatives:
            continue
        counts = [sum(r['rating'] == star for r in negatives) for star in range(1, 6)]
        unrated = sum(r['rating'] is None for r in negatives)
        rated = [r['rating'] for r in negatives if r['rating'] is not None]
        lines.append(f"| {category} | {len(negatives)} | {' | '.join(map(str, counts))} | {unrated} | {fmt(safe_div(sum(rated), len(rated)))} |")
    lines.append('')

    lines += ['## 4. Negative comments missed by the sentiment/rating gate', '']
    negatives = [r for r in rows if r['source'] == 'feedback' and r['human_sentiment'] == 'negative']
    missed = [r for r in negatives if not r['analyzed']]
    lines += [f'Human-negative review comments in the sample: {len(negatives)}. Never analyzed by the system: {len(missed)}'
              + (f' ({len(missed) / len(negatives):.0%}).' if negatives else '.'),
              'The unanalyzed part of the sample is a small random draw, so treat this as evidence that misses exist and what they look like, '
              'not as a population estimate.', '']
    if missed:
        lines.append('Missed items: ' + ', '.join(r['id'] for r in missed[:20]))
        lines.append('')

    report = '\n'.join(lines)
    print(report)
    if args.out:
        Path(args.out).write_text(report, encoding='utf-8')
        print(f'\nWritten to {args.out}', file=sys.stderr)


if __name__ == '__main__':
    main()