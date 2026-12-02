"""Generate and score a fixed, synthetic clinic sentiment benchmark."""

import argparse
from collections import Counter
import csv
import hashlib
import json
import os
from pathlib import Path
import random
import sys

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE.parent))

LABELS = ('negative', 'neutral', 'positive')
LANGUAGES = ('English', 'Filipino', 'Taglish')
CONTEXTS = {
    'English': (
        '{}', 'I went in on a weekday. {}', '{} This happened on my most recent visit.',
        'My sister came with me that day. {}', '{} I was there in the afternoon.',
        'I came from a nearby neighborhood. {}',
    ),
    'Filipino': (
        '{}', 'Pumunta ako roon sa araw ng pasok. {}', '{} Nangyari ito noong huli kong punta.',
        'Kasama ko ang kapatid ko noon. {}', '{} Nandoon ako nang hapon.',
        'Galing ako sa kalapit na barangay. {}',
    ),
    'Taglish': (
        '{}', 'Weekday ako pumunta sa clinic. {}', '{} Ito yung nangyari sa latest visit ko.',
        'Kasama ko sister ko nung araw na yun. {}', '{} Afternoon ako nandoon sa clinic.',
        'Galing ako sa kabilang barangay that day. {}',
    ),
}


def generate_comments():
    rng = random.Random(12001)
    templates = {}
    for line in (HERE / 'clinic_benchmark_templates.txt').read_text(encoding='utf-8').splitlines():
        if not line or line.startswith('#'):
            continue
        topic, language, *texts = (field.strip() for field in line.split('|'))
        if language not in LANGUAGES or len(texts) != len(LABELS) or (topic, language) in templates:
            raise ValueError(f'Invalid template row for {topic}, {language}')
        templates[topic, language] = dict(zip(LABELS, texts, strict=True))

    topics = sorted({topic for topic, _ in templates})
    if len(topics) != 20:
        raise ValueError(f'Expected 20 topics, found {len(topics)}')
    comments = []
    for language in LANGUAGES:
        for label in LABELS:
            extra_count = 12 if (language, label) == ('Taglish', 'neutral') else 11
            extra_topics = rng.sample(topics, extra_count)
            for topic in topics:
                anchor = templates[topic, language][label]
                variants = CONTEXTS[language] if topic in extra_topics else CONTEXTS[language][:-1]
                for variant, context in enumerate(variants):
                    comments.append({
                        'text': context.format(anchor), 'language': language, 'topic': topic,
                        'reference_label': label, 'context_variant': variant,
                    })
    rng.shuffle(comments)
    return [{'id': f'CLINIC-{index:04}', **row} for index, row in enumerate(comments, 1)]


def write_jsonl(path, rows):
    with path.open('w', encoding='utf-8', newline='\n') as output:
        for row in rows:
            output.write(json.dumps(row, ensure_ascii=False) + '\n')


def score(rows):
    from sklearn.metrics import accuracy_score, classification_report, confusion_matrix

    references = [row['reference_label'] for row in rows]
    predictions = [row['predicted_label'] for row in rows]
    return {
        'sample_size': len(rows),
        'accuracy': accuracy_score(references, predictions),
        'confusion_matrix': confusion_matrix(references, predictions, labels=LABELS).tolist(),
        'classification_report': classification_report(
            references, predictions, labels=LABELS, output_dict=True, zero_division=0,
        ),
    }


def format_report(results):
    lines = [
        '# Clinic sentiment evaluation', '',
        'The 1,000 synthetic comments cover 20 clinic topics and three languages. The themes',
        'include those seen in public Lipa clinic discussions, such as repeat dental visits,',
        'affordability, and staff interactions. The input text was written for the benchmark.', '',
        'The author assigned the intended sentiment and language while writing each of the',
        '180 base comments, before inference. Factual descriptions were written as Neutral.',
        'Other examples express a favorable or unfavorable experience, including some with',
        'contrasting wording. Each base comment appears once on its own and four or five',
        'times with added context. The reference labels received no independent human review.', '',
        'These scores describe performance on this synthetic challenge set. The context',
        'variants are correlated, and the near-balanced language and class counts are by',
        'design. The set cannot establish the model’s real patient-feedback performance or',
        'complete Revision 12’s independently labeled dataset requirement.', '',
        f"- Model SHA-256 `{results['model_sha256']}`",
        f"- Dataset SHA-256 `{results['dataset_sha256']}`",
        f"- Repository commit `{results['git_commit']}`",
        f"- Exact overlap with the available processed corpus after legacy normalization: {results['exact_corpus_overlap']}",
        '- Each comment was sent through the Django `/api/predict/` route. All 1,000 returned a prediction.',
        '- Confusion matrices show counts. Rows give the reference class and columns give the predicted class.',
        '',
        'Theme references: [Lipa dental care discussion](https://www.reddit.com/r/LipaCity/comments/1wgnwr7/best_dental_clinic_in_lipa/),',
        '[Lipa dental affordability discussion](https://www.reddit.com/r/LipaCity/comments/1xxojae/reco_naman_ng_affordable_but_good_dental_clinics/),',
        'and [Lipa clinic experience listing](https://gandaph.com/facial-centers/lipa-city/dr-kevin-aesthetic-and-medical-center-lipa/).', '',
        '## Summary', '', '| Group | N | Accuracy | Macro F1 |', '|---|---:|---:|---:|',
    ]
    for group, metrics in results['groups'].items():
        macro_f1 = metrics['classification_report']['macro avg']['f1-score']
        lines.append(f"| {group} | {metrics['sample_size']} | {metrics['accuracy']:.2%} | {macro_f1:.2%} |")
    for group, metrics in results['groups'].items():
        lines.extend(['', f'## {group}', '', '| Reference / Prediction | Negative | Neutral | Positive |', '|---|---:|---:|---:|'])
        for label, counts in zip(LABELS, metrics['confusion_matrix'], strict=True):
            lines.append(f'| {label.title()} | ' + ' | '.join(map(str, counts)) + ' |')
        lines.extend(['', '| Class | Precision | Recall | F1 | Support |', '|---|---:|---:|---:|---:|'])
        for label in (*LABELS, 'macro avg', 'weighted avg'):
            row = metrics['classification_report'][label]
            lines.append(f"| {label.title()} | {row['precision']:.2%} | {row['recall']:.2%} | {row['f1-score']:.2%} | {row['support']:.0f} |")
    return '\n'.join(lines) + '\n'


def main():
    import subprocess

    import django
    from django.test import Client, override_settings
    from sentiment_api.text_preprocessing import normalize_text

    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('output_dir', type=Path)
    args = parser.parse_args()
    output = args.output_dir
    output.mkdir(parents=True, exist_ok=False)

    comments = generate_comments()
    normalized = {normalize_text(row['text'], 'legacy') for row in comments}
    if len(comments) != 1000 or len(normalized) != 1000 or '' in normalized:
        raise ValueError('Expected exactly 1,000 unique, nonempty normalized comments')
    if Counter((row['language'], row['reference_label']) for row in comments) != {
        (language, label): 112 if (language, label) == ('Taglish', 'neutral') else 111
        for language in LANGUAGES for label in LABELS
    }:
        raise ValueError('Unexpected language and reference-label totals')

    with (HERE / 'data' / 'processed_reviews.csv').open(encoding='utf-8-sig', newline='') as corpus:
        corpus_texts = {normalize_text(row['review_text'], 'legacy') for row in csv.DictReader(corpus)}
    overlap = len(normalized & corpus_texts)
    if overlap:
        raise ValueError(f'Found {overlap} exact normalized matches with the existing processed corpus')

    dataset = output / 'comments.jsonl'
    write_jsonl(dataset, comments)
    dataset_sha = hashlib.sha256(dataset.read_bytes()).hexdigest()

    os.environ.setdefault('DJANGO_SETTINGS_MODULE', 'sentiment_service.settings')
    django.setup()
    from sentiment_api.views import MODEL_PATH

    model_sha = hashlib.sha256(MODEL_PATH.read_bytes()).hexdigest()
    client = Client()
    predictions = []
    with override_settings(ALLOWED_HOSTS=['testserver']):
        for row in comments:
            response = client.post('/api/predict/', {'feedback_text': row['text']}, content_type='application/json')
            if response.status_code != 200:
                raise RuntimeError(f"Prediction failed for {row['id']} (HTTP {response.status_code})")
            result = response.json()
            prediction = result['sentiment_label'].lower()
            if prediction not in LABELS:
                raise ValueError(f'Unexpected model label: {prediction}')
            predictions.append({**row, 'predicted_label': prediction, 'confidence': result['confidence_score']})

    results = {
        'source': 'synthetic', 'reference_labels': 'author-assigned before scoring',
        'model_sha256': model_sha, 'dataset_sha256': dataset_sha,
        'git_commit': subprocess.check_output(['git', '-C', str(HERE), 'rev-parse', 'HEAD'], text=True).strip(),
        'exact_corpus_overlap': overlap,
        'matrix_label_order': LABELS,
        'groups': {'Overall': score(predictions)},
    }
    for language in LANGUAGES:
        results['groups'][language] = score([row for row in predictions if row['language'] == language])
    results['groups']['Base comments only'] = score([row for row in predictions if row['context_variant'] == 0])

    write_jsonl(output / 'predictions.jsonl', predictions)
    (output / 'metrics.json').write_text(json.dumps(results, indent=2) + '\n', encoding='utf-8')
    (output / 'report.md').write_text(format_report(results), encoding='utf-8')
    print(f'Scored {len(predictions)} comments. Report: {output.resolve() / "report.md"}')


if __name__ == '__main__':
    main()
