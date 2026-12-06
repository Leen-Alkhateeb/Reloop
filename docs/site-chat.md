# RELOOP site chat

The chat is a Blade component styled with the site's existing palette and fonts. It follows the page's `dir` attribute, becomes full-screen on narrow screens, and sends requests to Laravel's `POST /api/chat` endpoint. Provider credentials and the knowledge file are only read by the server.

## Run locally

1. Copy `.env.example` to `.env` if needed, then set `APP_KEY`, database settings, and the API key for the selected provider.
2. Install the project dependencies if they are not installed:

   ```sh
   composer install
   npm install
   ```

3. Use Node.js 18.19 or newer, since Laravel runs the server-side `providers.js` adapter with Node's built-in `fetch`.
4. Build the front-end assets and start Laravel:

   ```sh
   npm run build
   php artisan serve
   ```

   During development, `npm run dev` can be used instead of the asset build.
5. After changing environment values, refresh Laravel's cached configuration:

   ```sh
   php artisan config:clear
   ```

`site-knowledge.json` is loaded from the project root and included in the server-side system prompt. Keep it out of `public/`; the browser only receives the generated reply.

## Choose a provider

Set one line in `.env`, then provide that provider's key:

```dotenv
AI_PROVIDER=gemini
# AI_PROVIDER=claude
# AI_PROVIDER=openai
```

Use `GEMINI_API_KEY`, `ANTHROPIC_API_KEY`, or `OPENAI_API_KEY` respectively. The model names can be overridden with `GEMINI_CHAT_MODEL`, `ANTHROPIC_MODEL`, and `OPENAI_MODEL`. Restart/clear config after changing the provider.

`AI_PROVIDER` was already used by image inspection. `IMAGE_AI_PROVIDER` keeps that existing feature independently configured; the example file sets it to Gemini so switching the chat provider does not change image inspection.

## Limits and configuration

- At most 12 conversation messages are accepted; each message is limited to 2,000 characters.
- Laravel rate-limits chat requests to 10 per minute per client IP.
- `CHAT_ALLOWED_ORIGINS` is a comma-separated CORS allowlist and defaults to `APP_URL`. Set it to the exact trusted origins if the site is served from more than one origin.
- Provider failures return HTTP 503 with a localized generic message; server logs contain diagnostic details, not API credentials.
