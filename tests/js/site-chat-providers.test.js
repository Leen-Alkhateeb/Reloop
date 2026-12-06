import assert from 'node:assert/strict';
import test from 'node:test';
import { providers } from '../../providers.js';

const originalFetch = globalThis.fetch;
const originalEnv = { ...process.env };

test.afterEach(() => {
    globalThis.fetch = originalFetch;
    for (const key of Object.keys(process.env)) {
        if (!(key in originalEnv)) delete process.env[key];
    }
    Object.assign(process.env, originalEnv);
});

test('Gemini sends chat history with the system prompt and server-side key', async () => {
    process.env.GEMINI_API_KEY = 'test-gemini-key';
    globalThis.fetch = async (url, options) => {
        assert.match(url, /gemini-2\.0-flash:generateContent$/);
        assert.equal(options.headers['x-goog-api-key'], 'test-gemini-key');
        const payload = JSON.parse(options.body);
        assert.equal(payload.systemInstruction.parts[0].text, 'site rules');
        assert.deepEqual(payload.contents[0], { role: 'user', parts: [{ text: 'hello' }] });
        return { ok: true, json: async () => ({ candidates: [{ content: { parts: [{ text: 'hi' }] } }] }) };
    };

    assert.equal(await providers.gemini({
        system: 'site rules',
        messages: [{ role: 'user', content: 'hello' }],
    }), 'hi');
});

test('Claude sends system instructions separately from the conversation', async () => {
    process.env.ANTHROPIC_API_KEY = 'test-claude-key';
    globalThis.fetch = async (url, options) => {
        assert.equal(url, 'https://api.anthropic.com/v1/messages');
        assert.equal(options.headers['x-api-key'], 'test-claude-key');
        const payload = JSON.parse(options.body);
        assert.equal(payload.system, 'site rules');
        assert.deepEqual(payload.messages, [{ role: 'user', content: 'hello' }]);
        return { ok: true, json: async () => ({ content: [{ text: 'hi' }] }) };
    };

    assert.equal(await providers.claude({
        system: 'site rules',
        messages: [{ role: 'user', content: 'hello' }],
    }), 'hi');
});

test('OpenAI sends system instructions and chat history through its server-side key', async () => {
    process.env.OPENAI_API_KEY = 'test-openai-key';
    globalThis.fetch = async (url, options) => {
        assert.equal(url, 'https://api.openai.com/v1/chat/completions');
        assert.equal(options.headers.authorization, 'Bearer test-openai-key');
        const payload = JSON.parse(options.body);
        assert.deepEqual(payload.messages, [
            { role: 'system', content: 'site rules' },
            { role: 'user', content: 'hello' },
        ]);
        return { ok: true, json: async () => ({ choices: [{ message: { content: 'hi' } }] }) };
    };

    assert.equal(await providers.openai({
        system: 'site rules',
        messages: [{ role: 'user', content: 'hello' }],
    }), 'hi');
});
