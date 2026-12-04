document.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-community-comment-form]');
    if (!form) return;
    event.preventDefault();

    const input = form.elements.body;
    const button = form.querySelector('button[type="submit"]');
    const feedback = form.querySelector('[data-comment-feedback]');
    if (!input?.value.trim()) return;

    button.disabled = true;
    form.setAttribute('aria-busy', 'true');
    if (feedback) {
        feedback.textContent = '';
        feedback.classList.add('hidden');
    }
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        const payload = await response.json();
        if (!response.ok) throw new Error(payload.message || Object.values(payload.errors || {}).flat()[0] || 'Could not send comment.');

        const comment = payload.comment;
        const row = document.createElement('div');
        row.className = 'review-comment-row';
        const avatar = document.createElement('a');
        avatar.href = comment.profile_url;
        avatar.className = 'grid h-8 w-8 shrink-0 place-items-center overflow-hidden rounded-full bg-gray-900 text-xs font-bold text-lime-300';
        if (comment.avatar_url) {
            const image = document.createElement('img');
            image.src = comment.avatar_url;
            image.alt = comment.name;
            image.className = 'h-full w-full object-cover';
            image.loading = 'lazy';
            avatar.append(image);
        } else avatar.textContent = comment.initial;
        const content = document.createElement('div');
        const author = document.createElement('a');
        author.href = comment.profile_url;
        author.textContent = comment.name;
        const body = document.createElement('p');
        body.textContent = comment.body;
        const time = document.createElement('time');
        time.className = 'ms-2 text-xs text-zinc-500';
        time.textContent = comment.time;
        author.append(time);
        content.append(author, body);
        row.append(avatar, content);
        form.before(row);
        const countLabel = form.closest('details')?.querySelector('[data-comment-count]');
        if (countLabel) countLabel.textContent = comment.comments_count_label;
        input.value = '';
    } catch (error) {
        if (feedback) {
            feedback.textContent = error.message;
            feedback.classList.remove('hidden');
        }
    } finally {
        button.disabled = false;
        form.removeAttribute('aria-busy');
    }
});
