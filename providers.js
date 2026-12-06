import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';

const endpoints = {
    gemini: 'https://generativelanguage.googleapis.com/v1beta/models/',
    claude: 'https://api.anthropic.com/v1/messages',
    openai: 'https://api.openai.com/v1/chat/completions',
};

async function postJson(url, headers, body) {
    const response = await fetch(url, {
        method: 'POST',
        headers: { 'content-type': 'application/json', ...headers },
        body: JSON.stringify(body),
        signal: AbortSignal.timeout(40000),
    });

    if (!response.ok) {
        throw new Error(`Provider request failed with status ${response.status}.`);
    }

    return response.json();
}

async function gemini({ system, messages }) {
    const key = process.env.GEMINI_API_KEY;
    if (!key) throw new Error('GEMINI_API_KEY is not configured.');

    const model = process.env.GEMINI_CHAT_MODEL || 'gemini-2.0-flash';
    const data = await postJson(
        `${endpoints.gemini}${encodeURIComponent(model)}:generateContent`,
        { 'x-goog-api-key': key },
        {
            systemInstruction: { parts: [{ text: system }] },
            contents: messages.map(({ role, content }) => ({
                role: role === 'assistant' ? 'model' : 'user',
                parts: [{ text: content }],
            })),
            generationConfig: { maxOutputTokens: 700 },
        },
    );

    const reply = data.candidates?.[0]?.content?.parts
        ?.map((part) => part.text || '')
        .join('')
        .trim();
    if (!reply) throw new Error('Gemini returned no text.');
    return reply;
}

async function claude({ system, messages }) {
    const key = process.env.ANTHROPIC_API_KEY;
    if (!key) throw new Error('ANTHROPIC_API_KEY is not configured.');

    const data = await postJson(
        endpoints.claude,
        {
            'x-api-key': key,
            'anthropic-version': '2023-06-01',
        },
        {
            model: process.env.ANTHROPIC_MODEL || 'claude-3-5-haiku-latest',
            max_tokens: 700,
            system,
            messages,
        },
    );

    const reply = data.content?.map((part) => part.text || '').join('').trim();
    if (!reply) throw new Error('Claude returned no text.');
    return reply;
}

async function openai({ system, messages }) {
    const key = process.env.OPENAI_API_KEY;
    if (!key) throw new Error('OPENAI_API_KEY is not configured.');

    const data = await postJson(
        endpoints.openai,
        { authorization: `Bearer ${key}` },
        {
            model: process.env.OPENAI_MODEL || 'gpt-4o-mini',
            messages: [{ role: 'system', content: system }, ...messages],
            max_tokens: 700,
        },
    );

    const reply = data.choices?.[0]?.message?.content?.trim();
    if (!reply) throw new Error('OpenAI returned no text.');
    return reply;
}

export const providers = { gemini, claude, openai };

async function main() {
    let input = '';
    for await (const chunk of process.stdin) input += chunk;

    try {
        const request = JSON.parse(input);
        const provider = process.env.AI_PROVIDER || 'gemini';
        if (!providers[provider]) throw new Error('Unsupported chat provider.');
        const reply = await providers[provider](request);
        process.stdout.write(JSON.stringify({ reply }));
    } catch (error) {
        process.stderr.write(`${error.message || 'Chat provider failed.'}\n`);
        process.exitCode = 1;
    }
}

if (process.argv[1] && import.meta.url === pathToFileURL(resolve(process.argv[1])).href) {
    await main();
}
