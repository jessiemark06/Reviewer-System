# PDF Exam Generator

A framework-free PHP app that extracts text from a PDF, asks a configured free-tier AI provider to create a temporary exam, and scores answers in the PHP session. It has no accounts and no database.

## Provider behavior

Only two providers are present in the application:

1. Gemini
2. Groq

The app tries Gemini first. If Gemini is unconfigured, times out, returns an error, or returns a rate-limit/quota response, it tries Groq. If Groq also fails or reaches its limit, it shows **AI generation is currently unavailable**. It never retries a provider repeatedly, upgrades an account, buys credits, or switches to a paid provider.

Provider account tier is controlled by the provider, not this PHP application. To avoid charges, use only free-tier API keys, do not attach a payment method, and do not upgrade either account. Gemini documents free usage for `gemini-2.5-flash-lite`; Groq publishes separate free-plan limits. [Gemini pricing](https://ai.google.dev/gemini-api/docs/pricing), [Gemini model](https://ai.google.dev/gemini-api/docs/models/gemini-2.5-flash-lite), [Groq free-plan limits](https://console.groq.com/docs/rate-limits).

## Configuration

Fill in either or both keys in `.env`. Empty keys are skipped.

```ini
GEMINI_API_KEY=
GEMINI_MODEL=gemini-2.5-flash-lite
GROQ_API_KEY=
GROQ_MODEL=groq/compound-mini
```

Keep `.env` private. It is ignored by Git and is read only by PHP; keys never reach browser JavaScript or HTML.

## Workflow

1. Upload a text-based PDF (PDF only, maximum 25 MB).
2. The server validates it, saves it with a random filename, and extracts text.
3. At most the first 100,000 characters are used for generation.
4. The generated JSON is validated and held only in the PHP session.
5. The user completes a one-question-at-a-time exam and gets an automatic score.

Image-only/scanned PDFs are rejected; OCR is not included. Uploads are deleted on restart and old uploads are cleaned after one day.

## Local setup

Requirements: PHP 8.2+ with `curl`, `fileinfo`, and `mbstring`; Composer; and a writable `uploads/` folder.

```bash
composer install
php -S localhost:8000
```

Open `http://localhost:8000`. For public hosting, use HTTPS, install Composer dependencies on the host, and ensure `.env` is not directly downloadable.
