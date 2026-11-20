/**
 * Ryzumi API - AI Chat Widget (Client Controller)
 * - Supports text + base64 images compressed to 70% JPEG quality via HTML5 Canvas
 * - Persists chat history & images in user-scoped localStorage
 * - Communicates exclusively with the authenticated Laravel server-side endpoint
 */

const IMAGE_QUALITY = 0.7;
const MAX_IMAGE_DIMENSION = 1600;
const MAX_STORED_MESSAGES = 60;
const MAX_HISTORY_TO_SEND = 12;

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function renderSafeMarkdown(rawText) {
    if (!rawText) return '';

    const codeBlocks = [];
    let text = String(rawText).replace(/\r\n/g, '\n');

    // Extract fenced code blocks before inline formatting
    text = text.replace(/```([a-zA-Z0-9_+-]*)\n([\s\S]*?)```/g, (_, lang, code) => {
        const index = codeBlocks.length;
        const safeLang = escapeHtml((lang || 'text').trim());
        const safeCode = escapeHtml(code.replace(/\n$/, ''));
        codeBlocks.push(
            `<div class="ai-code-block my-2 rounded-md border border-border bg-background overflow-hidden">` +
                `<div class="flex items-center justify-between px-2.5 py-1 border-b border-border bg-muted/60 text-[11px] font-mono text-muted-foreground">` +
                    `<span>${safeLang}</span>` +
                    `<button type="button" data-ai-copy-code class="hover:text-foreground transition-colors cursor-pointer">Copy</button>` +
                `</div>` +
                `<pre class="p-2.5 overflow-x-auto text-xs font-mono leading-relaxed text-foreground"><code>${safeCode}</code></pre>` +
            `</div>`
        );
        return `@@CODEBLOCK_${index}@@`;
    });

    text = escapeHtml(text);

    // Inline code
    text = text.replace(/`([^`\n]+)`/g, '<code class="px-1 py-0.5 rounded bg-background/80 border border-border font-mono text-[11px]">$1</code>');

    // Bold & Italic
    text = text.replace(/\*\*([^*\n]+)\*\*/g, '<strong class="font-semibold text-foreground">$1</strong>');
    text = text.replace(/(^|[^*])\*([^*\n]+)\*/g, '$1<em>$2</em>');

    // Safe links: [label](url) for http(s) or relative dashboard/docs paths
    text = text.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+|\/[^\s)]+)\)/g, (_, label, url) => {
        const isExternal = url.startsWith('http');
        const target = isExternal ? ' target="_blank" rel="noopener noreferrer"' : '';
        return `<a href="${url}"${target} class="text-primary underline underline-offset-2 hover:opacity-80">${label}</a>`;
    });

    // Headings & Lists line-by-line
    const lines = text.split('\n');
    const htmlParts = [];
    let inUl = false;
    let inOl = false;

    const closeLists = () => {
        if (inUl) {
            htmlParts.push('</ul>');
            inUl = false;
        }
        if (inOl) {
            htmlParts.push('</ol>');
            inOl = false;
        }
    };

    for (const line of lines) {
        const trimmed = line.trim();

        if (/^@@CODEBLOCK_\d+@@$/.test(trimmed)) {
            closeLists();
            htmlParts.push(trimmed);
            continue;
        }

        const headingMatch = trimmed.match(/^(#{1,3})\s+(.+)$/);
        if (headingMatch) {
            closeLists();
            htmlParts.push(`<div class="font-semibold text-foreground mt-2 mb-1">${headingMatch[2]}</div>`);
            continue;
        }

        const ulMatch = trimmed.match(/^[-*]\s+(.+)$/);
        if (ulMatch) {
            if (inOl) {
                htmlParts.push('</ol>');
                inOl = false;
            }
            if (!inUl) {
                htmlParts.push('<ul class="list-disc pl-4 my-1 space-y-0.5">');
                inUl = true;
            }
            htmlParts.push(`<li>${ulMatch[1]}</li>`);
            continue;
        }

        const olMatch = trimmed.match(/^\d+\.\s+(.+)$/);
        if (olMatch) {
            if (inUl) {
                htmlParts.push('</ul>');
                inUl = false;
            }
            if (!inOl) {
                htmlParts.push('<ol class="list-decimal pl-4 my-1 space-y-0.5">');
                inOl = true;
            }
            htmlParts.push(`<li>${olMatch[1]}</li>`);
            continue;
        }

        closeLists();
        if (trimmed === '') {
            htmlParts.push('<div class="h-1.5"></div>');
        } else {
            htmlParts.push(`<p class="leading-relaxed">${line}</p>`);
        }
    }
    closeLists();

    let rendered = htmlParts.join('');
    codeBlocks.forEach((block, idx) => {
        rendered = rendered.replace(`@@CODEBLOCK_${idx}@@`, block);
    });

    return rendered;
}

/**
 * Compress an image File/Blob to base64 JPEG at 70% quality using HTML5 Canvas.
 */
function compressImageToBase64(file) {
    return new Promise((resolve, reject) => {
        if (!file || !file.type || !file.type.startsWith('image/')) {
            reject(new Error('Invalid image file'));
            return;
        }

        const reader = new FileReader();
        reader.onerror = () => reject(new Error('Failed to read image file'));
        reader.onload = (event) => {
            const img = new Image();
            img.onerror = () => reject(new Error('Failed to decode image'));
            img.onload = () => {
                let { width, height } = img;

                if (width > MAX_IMAGE_DIMENSION || height > MAX_IMAGE_DIMENSION) {
                    const ratio = Math.min(MAX_IMAGE_DIMENSION / width, MAX_IMAGE_DIMENSION / height);
                    width = Math.max(1, Math.round(width * ratio));
                    height = Math.max(1, Math.round(height * ratio));
                }

                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;

                const ctx = canvas.getContext('2d');
                if (!ctx) {
                    reject(new Error('Canvas context unavailable'));
                    return;
                }

                // Fill white background so transparent PNGs compress cleanly to JPEG
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, width, height);
                ctx.drawImage(img, 0, 0, width, height);

                const base64 = canvas.toDataURL('image/jpeg', IMAGE_QUALITY);
                const approxBytes = Math.round((base64.length * 3) / 4);
                resolve({ base64, sizeBytes: approxBytes });
            };
            img.src = event.target.result;
        };
        reader.readAsDataURL(file);
    });
}

function formatBytes(bytes) {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

function formatTime(isoString) {
    try {
        const d = new Date(isoString);
        return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    } catch {
        return '';
    }
}

export function initAiChatWidget() {
    const root = document.getElementById('ai-chat-widget');
    if (!root || root.dataset.initialized === '1') {
        return;
    }
    root.dataset.initialized = '1';

    const endpoint = root.dataset.endpoint;
    const userId = root.dataset.userId || 'guest';
    const storageKey = `ryzumi_ai_chat_v1_u_${userId}`;
    let i18n = {};
    try {
        i18n = JSON.parse(root.dataset.i18n || '{}');
    } catch {
        i18n = {};
    }

    const toggleBtn = root.querySelector('[data-ai-toggle]');
    const panel = root.querySelector('[data-ai-panel]');
    const closeBtn = root.querySelector('[data-ai-close]');
    const clearBtn = root.querySelector('[data-ai-clear]');
    const messagesEl = root.querySelector('[data-ai-messages]');
    const emptyStateEl = root.querySelector('[data-ai-empty]');
    const form = root.querySelector('[data-ai-form]');
    const input = root.querySelector('[data-ai-input]');
    const sendBtn = root.querySelector('[data-ai-send]');
    const fileInput = root.querySelector('[data-ai-file]');
    const attachBtn = root.querySelector('[data-ai-attach]');
    const previewWrap = root.querySelector('[data-ai-preview-wrap]');
    const previewImg = root.querySelector('[data-ai-preview-img]');
    const previewSize = root.querySelector('[data-ai-preview-size]');
    const previewRemove = root.querySelector('[data-ai-preview-remove]');
    const iconOpen = root.querySelector('[data-ai-icon-open]');
    const iconClose = root.querySelector('[data-ai-icon-close]');
    const dropOverlay = root.querySelector('[data-ai-drop-overlay]');

    let isOpen = false;
    let isLoading = false;
    let pendingImageBase64 = null;
    let messages = loadHistory();

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return (meta && meta.getAttribute('content')) || root.dataset.csrf || '';
    }

    function loadHistory() {
        try {
            const raw = localStorage.getItem(storageKey);
            if (!raw) return [];
            const parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    }

    function saveHistory(list) {
        const trimmed = list.slice(-MAX_STORED_MESSAGES);
        try {
            localStorage.setItem(storageKey, JSON.stringify(trimmed));
            messages = trimmed;
            return;
        } catch {
            // Handle localStorage quota exceeded gracefully by trimming oldest entries
        }

        const copy = [...trimmed];
        while (copy.length > 1) {
            // First try dropping oldest embedded image to keep text history
            const oldestImageIdx = copy.findIndex((m) => m.image);
            if (oldestImageIdx !== -1 && oldestImageIdx < copy.length - 1) {
                copy[oldestImageIdx] = { ...copy[oldestImageIdx], image: null };
            } else {
                copy.shift();
            }

            try {
                localStorage.setItem(storageKey, JSON.stringify(copy));
                messages = copy;
                if (typeof window.showToast === 'function') {
                    window.showToast(
                        i18n.storageTrimTitle || 'Storage optimized',
                        i18n.storageTrimText || 'Older chat media was trimmed to fit browser storage.',
                        'info'
                    );
                }
                return;
            } catch {
                // Keep trimming
            }
        }
    }

    function setOpen(nextState) {
        isOpen = nextState;
        if (isOpen) {
            panel.classList.remove('hidden');
            panel.classList.add('flex');
            iconOpen.classList.add('hidden');
            iconOpen.classList.remove('inline-flex');
            iconClose.classList.remove('hidden');
            iconClose.classList.add('inline-flex');
            toggleBtn.setAttribute('aria-expanded', 'true');
            scrollToBottom();
            setTimeout(() => input.focus(), 60);
        } else {
            panel.classList.add('hidden');
            panel.classList.remove('flex');
            iconOpen.classList.remove('hidden');
            iconOpen.classList.add('inline-flex');
            iconClose.classList.add('hidden');
            iconClose.classList.remove('inline-flex');
            toggleBtn.setAttribute('aria-expanded', 'false');
        }
    }

    function scrollToBottom() {
        requestAnimationFrame(() => {
            messagesEl.scrollTop = messagesEl.scrollHeight;
        });
    }

    function setPendingImage(base64, sizeBytes) {
        pendingImageBase64 = base64;
        if (base64) {
            previewImg.src = base64;
            previewSize.textContent = `${formatBytes(sizeBytes)} · JPEG 70%`;
            previewWrap.classList.remove('hidden');
            previewWrap.classList.add('flex');
        } else {
            previewImg.src = '';
            previewSize.textContent = '';
            previewWrap.classList.add('hidden');
            previewWrap.classList.remove('flex');
            fileInput.value = '';
        }
        updateSendState();
    }

    function updateSendState() {
        const hasContent = input.value.trim().length > 0 || Boolean(pendingImageBase64);
        sendBtn.disabled = isLoading || !hasContent;
    }

    function autoResizeTextarea() {
        input.style.height = 'auto';
        input.style.height = `${Math.min(input.scrollHeight, 120)}px`;
    }

    function openImageLightbox(src) {
        if (typeof window.Swal !== 'undefined') {
            const isDark = document.documentElement.classList.contains('dark');
            window.Swal.fire({
                imageUrl: src,
                imageAlt: 'Uploaded image',
                showConfirmButton: false,
                showCloseButton: true,
                width: 'auto',
                padding: '0.75rem',
                background: isDark ? '#0e0e11' : '#ffffff',
                color: isDark ? '#fafafa' : '#09090b',
            });
        }
    }

    function renderMessages() {
        // Clear existing message nodes except empty state
        messagesEl.querySelectorAll('[data-ai-msg-item], [data-ai-typing]').forEach((el) => el.remove());

        if (messages.length === 0 && !isLoading) {
            emptyStateEl.classList.remove('hidden');
        } else {
            emptyStateEl.classList.add('hidden');
        }

        messages.forEach((msg) => {
            const isUser = msg.role === 'user';
            const wrapper = document.createElement('div');
            wrapper.setAttribute('data-ai-msg-item', '1');
            wrapper.className = `flex flex-col ${isUser ? 'items-end' : 'items-start'} gap-1`;

            const bubble = document.createElement('div');
            bubble.className = isUser
                ? 'max-w-[85%] rounded-lg rounded-br-xs bg-primary text-primary-foreground px-3 py-2 text-xs leading-relaxed break-words'
                : 'max-w-[90%] rounded-lg rounded-bl-xs bg-muted/80 text-foreground border border-border px-3 py-2 text-xs leading-relaxed break-words ai-markdown';

            if (msg.image) {
                const imgEl = document.createElement('img');
                imgEl.src = msg.image;
                imgEl.alt = 'Attachment';
                imgEl.className = 'max-h-44 w-auto rounded-md border border-white/20 mb-1.5 cursor-zoom-in object-contain bg-black/10';
                imgEl.addEventListener('click', () => openImageLightbox(msg.image));
                bubble.appendChild(imgEl);
            }

            if (msg.content) {
                const contentEl = document.createElement('div');
                if (isUser) {
                    contentEl.className = 'whitespace-pre-wrap';
                    contentEl.textContent = msg.content;
                } else {
                    contentEl.innerHTML = renderSafeMarkdown(msg.content);
                }
                bubble.appendChild(contentEl);
            }

            wrapper.appendChild(bubble);

            // Meta line (timestamp + model)
            const meta = document.createElement('div');
            meta.className = 'flex items-center gap-1.5 px-1 text-[10px] font-mono text-muted-foreground';
            const timeText = msg.timestamp ? formatTime(msg.timestamp) : '';
            if (!isUser && msg.model) {
                meta.textContent = `${msg.model}${timeText ? ' · ' + timeText : ''}`;
            } else if (timeText) {
                meta.textContent = timeText;
            }
            if (meta.textContent) {
                wrapper.appendChild(meta);
            }

            messagesEl.appendChild(wrapper);
        });

        if (isLoading) {
            const typing = document.createElement('div');
            typing.setAttribute('data-ai-typing', '1');
            typing.className = 'flex items-start';
            typing.innerHTML =
                `<div class="inline-flex items-center gap-2 rounded-lg rounded-bl-xs bg-muted/80 border border-border px-3 py-2 text-xs text-muted-foreground">` +
                    `<i class="fas fa-circle-notch fa-spin text-primary text-[11px]"></i>` +
                    `<span>${escapeHtml(i18n.thinking || 'Thinking...')}</span>` +
                `</div>`;
            messagesEl.appendChild(typing);
        }

        scrollToBottom();
    }

    async function handleImageFile(file) {
        if (!file || !file.type.startsWith('image/')) {
            if (typeof window.showToast === 'function') {
                window.showToast(
                    i18n.invalidImageTitle || 'Unsupported file',
                    i18n.invalidImageText || 'Please choose a valid image file.',
                    'warning'
                );
            }
            return;
        }

        try {
            const { base64, sizeBytes } = await compressImageToBase64(file);
            setPendingImage(base64, sizeBytes);
        } catch {
            if (typeof window.showToast === 'function') {
                window.showToast(
                    i18n.compressErrorTitle || 'Image error',
                    i18n.compressErrorText || 'Failed to compress the selected image.',
                    'error'
                );
            }
        }
    }

    function createStreamingBubble() {
        // Remove the initial "Thinking..." indicator once streaming starts
        messagesEl.querySelectorAll('[data-ai-typing]').forEach((el) => el.remove());

        const wrapper = document.createElement('div');
        wrapper.setAttribute('data-ai-streaming', '1');
        wrapper.className = 'flex flex-col items-start gap-1';

        const bubble = document.createElement('div');
        bubble.className =
            'max-w-[90%] rounded-lg rounded-bl-xs bg-muted/80 text-foreground border border-border px-3 py-2 text-xs leading-relaxed break-words ai-markdown';

        const contentEl = document.createElement('div');
        bubble.appendChild(contentEl);
        wrapper.appendChild(bubble);

        const metaEl = document.createElement('div');
        metaEl.className = 'flex items-center gap-1.5 px-1 text-[10px] font-mono text-muted-foreground';
        wrapper.appendChild(metaEl);

        messagesEl.appendChild(wrapper);

        return { wrapper, contentEl, metaEl };
    }

    async function sendMessage(overrideText = null) {
        if (isLoading) return;

        const text = (overrideText !== null ? overrideText : input.value).trim();
        const image = pendingImageBase64;

        if (!text && !image) return;

        // Snapshot history before appending current turn
        const historyPayload = messages.slice(-MAX_HISTORY_TO_SEND).map((m) => ({
            role: m.role,
            content: m.content || '',
            image: m.role === 'user' && m.image ? m.image : null,
        }));

        const userMsg = {
            id: Date.now().toString(36),
            role: 'user',
            content: text,
            image: image || null,
            timestamp: new Date().toISOString(),
        };

        messages.push(userMsg);
        saveHistory(messages);

        if (overrideText === null) {
            input.value = '';
            autoResizeTextarea();
        }
        setPendingImage(null, 0);

        isLoading = true;
        updateSendState();
        renderMessages();

        let streamNodes = null;
        let fullText = '';
        let displayedText = '';
        let streamModel = '';
        let streamError = null;
        let streamFinished = false;
        let rafId = null;

        const updateStreamingDom = (showCursor) => {
            if (!streamNodes) return;
            const rendered = renderSafeMarkdown(displayedText);
            streamNodes.contentEl.innerHTML = showCursor
                ? `${rendered}<span class="ai-stream-cursor" aria-hidden="true"></span>`
                : rendered;
            if (streamModel) {
                streamNodes.metaEl.textContent = streamModel;
            }
            scrollToBottom();
        };

        const drainTypingQueue = () => {
            return new Promise((resolve) => {
                const step = () => {
                    if (displayedText.length < fullText.length) {
                        const remaining = fullText.length - displayedText.length;
                        // Adaptive chunk size so typing always looks smooth yet never lags behind fast streams
                        const charsPerFrame = remaining > 120 ? Math.ceil(remaining / 8) : remaining > 30 ? 6 : 3;
                        displayedText = fullText.slice(0, displayedText.length + charsPerFrame);
                        updateStreamingDom(true);
                        rafId = requestAnimationFrame(step);
                    } else if (!streamFinished) {
                        rafId = requestAnimationFrame(step);
                    } else {
                        rafId = null;
                        resolve();
                    }
                };
                rafId = requestAnimationFrame(step);
            });
        };

        const ensureStreamStarted = () => {
            if (!streamNodes) {
                streamNodes = createStreamingBubble();
                updateStreamingDom(true);
            }
        };

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'text/event-stream, application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    message: text,
                    image: image || null,
                    history: historyPayload,
                }),
            });

            const contentType = (response.headers.get('Content-Type') || '').toLowerCase();

            if (!response.ok || !contentType.includes('text/event-stream') || !response.body) {
                const json = await response.json().catch(() => null);
                if (!response.ok || !json || !json.status) {
                    const errMsg = (json && json.message) || i18n.requestFailed || 'Failed to get a response from AI.';
                    messages.push({
                        id: `${Date.now().toString(36)}_err`,
                        role: 'assistant',
                        content: `**Error:** ${errMsg}`,
                        image: null,
                        timestamp: new Date().toISOString(),
                    });
                } else {
                    // Animate non-SSE JSON reply smoothly as well
                    streamModel = json.data?.model || '';
                    fullText = json.data?.reply || '';
                    ensureStreamStarted();
                    streamFinished = true;
                    await drainTypingQueue();

                    messages.push({
                        id: `${Date.now().toString(36)}_ai`,
                        role: 'assistant',
                        content: fullText,
                        image: null,
                        model: streamModel,
                        timestamp: new Date().toISOString(),
                    });
                }
                saveHistory(messages);
                return;
            }

            // Read real-time SSE stream
            const reader = response.body.getReader();
            const decoder = new TextDecoder('utf-8');
            let sseBuffer = '';
            let typingPromise = null;

            const handleSseEvent = (eventName, rawData) => {
                let payload = null;
                try {
                    payload = JSON.parse(rawData);
                } catch {
                    return;
                }

                if (eventName === 'meta') {
                    if (payload.model) {
                        streamModel = payload.model;
                        if (streamNodes) {
                            streamNodes.metaEl.textContent = streamModel;
                        }
                    }
                } else if (eventName === 'delta') {
                    const chunkText = typeof payload.text === 'string' ? payload.text : '';
                    if (chunkText !== '') {
                        fullText += chunkText;
                        ensureStreamStarted();
                        if (!typingPromise) {
                            typingPromise = drainTypingQueue();
                        }
                    }
                } else if (eventName === 'done') {
                    if (payload.model) {
                        streamModel = payload.model;
                    }
                } else if (eventName === 'error') {
                    streamError = payload.message || i18n.requestFailed || 'Failed to get a response from AI.';
                }
            };

            while (true) {
                const { value, done } = await reader.read();
                if (done) break;

                sseBuffer += decoder.decode(value, { stream: true });
                const frames = sseBuffer.split('\n\n');
                sseBuffer = frames.pop() || '';

                for (const frame of frames) {
                    const lines = frame.split('\n');
                    let eventName = 'message';
                    const dataLines = [];

                    for (const line of lines) {
                        if (line.startsWith('event:')) {
                            eventName = line.slice(6).trim();
                        } else if (line.startsWith('data:')) {
                            dataLines.push(line.slice(5).trim());
                        }
                    }

                    if (dataLines.length > 0) {
                        handleSseEvent(eventName, dataLines.join('\n'));
                    }
                }
            }

            streamFinished = true;
            if (typingPromise) {
                await typingPromise;
            }

            if (streamError && fullText.trim() === '') {
                messages.push({
                    id: `${Date.now().toString(36)}_err`,
                    role: 'assistant',
                    content: `**Error:** ${streamError}`,
                    image: null,
                    timestamp: new Date().toISOString(),
                });
            } else if (fullText.trim() !== '') {
                messages.push({
                    id: `${Date.now().toString(36)}_ai`,
                    role: 'assistant',
                    content: fullText.trim(),
                    image: null,
                    model: streamModel,
                    timestamp: new Date().toISOString(),
                });
            } else {
                messages.push({
                    id: `${Date.now().toString(36)}_err`,
                    role: 'assistant',
                    content: `**Error:** ${i18n.requestFailed || 'Failed to get a response from AI.'}`,
                    image: null,
                    timestamp: new Date().toISOString(),
                });
            }

            saveHistory(messages);
        } catch {
            streamFinished = true;
            if (rafId) cancelAnimationFrame(rafId);
            messages.push({
                id: `${Date.now().toString(36)}_net`,
                role: 'assistant',
                content: `**Error:** ${i18n.networkError || 'Network error. Please check your connection and try again.'}`,
                image: null,
                timestamp: new Date().toISOString(),
            });
            saveHistory(messages);
        } finally {
            streamFinished = true;
            if (rafId) cancelAnimationFrame(rafId);
            messagesEl.querySelectorAll('[data-ai-streaming]').forEach((el) => el.remove());
            isLoading = false;
            updateSendState();
            renderMessages();
        }
    }

    // Event bindings
    toggleBtn.addEventListener('click', () => setOpen(!isOpen));
    closeBtn.addEventListener('click', () => setOpen(false));

    clearBtn.addEventListener('click', () => {
        if (messages.length === 0) return;

        const doClear = () => {
            messages = [];
            try {
                localStorage.removeItem(storageKey);
            } catch {
                // ignore
            }
            renderMessages();
        };

        if (typeof window.Swal !== 'undefined') {
            const isDark = document.documentElement.classList.contains('dark');
            window.Swal.fire({
                title: i18n.clearConfirmTitle || 'Clear chat history?',
                text: i18n.clearConfirmText || 'All saved messages and images in this browser will be removed.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: i18n.clearConfirmYes || 'Clear',
                cancelButtonText: i18n.cancel || 'Cancel',
                background: isDark ? '#0e0e11' : '#ffffff',
                color: isDark ? '#fafafa' : '#09090b',
            }).then((res) => {
                if (res.isConfirmed) {
                    doClear();
                }
            });
        } else {
            doClear();
        }
    });

    attachBtn.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', (e) => {
        const file = e.target.files && e.target.files[0];
        if (file) {
            handleImageFile(file);
        }
    });

    previewRemove.addEventListener('click', () => setPendingImage(null, 0));

    input.addEventListener('input', () => {
        autoResizeTextarea();
        updateSendState();
    });

    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    // Support Ctrl+V image paste
    input.addEventListener('paste', (e) => {
        const items = e.clipboardData && e.clipboardData.items;
        if (!items) return;
        for (const item of items) {
            if (item.type && item.type.startsWith('image/')) {
                e.preventDefault();
                const file = item.getAsFile();
                if (file) handleImageFile(file);
                break;
            }
        }
    });

    // Support drag-and-drop image upload onto the chat panel
    let dragCounter = 0;
    panel.addEventListener('dragenter', (e) => {
        e.preventDefault();
        dragCounter++;
        dropOverlay.classList.remove('hidden');
        dropOverlay.classList.add('flex');
    });
    panel.addEventListener('dragover', (e) => e.preventDefault());
    panel.addEventListener('dragleave', (e) => {
        e.preventDefault();
        dragCounter = Math.max(0, dragCounter - 1);
        if (dragCounter === 0) {
            dropOverlay.classList.add('hidden');
            dropOverlay.classList.remove('flex');
        }
    });
    panel.addEventListener('drop', (e) => {
        e.preventDefault();
        dragCounter = 0;
        dropOverlay.classList.add('hidden');
        dropOverlay.classList.remove('flex');
        const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
        if (file) handleImageFile(file);
    });

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        sendMessage();
    });

    // Quick suggestion buttons
    root.querySelectorAll('[data-ai-prompt]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const promptText = btn.getAttribute('data-ai-prompt');
            if (promptText) {
                sendMessage(promptText);
            }
        });
    });

    // Delegated copy code button inside markdown blocks
    messagesEl.addEventListener('click', (e) => {
        const copyBtn = e.target.closest('[data-ai-copy-code]');
        if (!copyBtn) return;
        const codeEl = copyBtn.closest('.ai-code-block')?.querySelector('code');
        if (!codeEl) return;
        navigator.clipboard.writeText(codeEl.textContent || '').then(() => {
            const prev = copyBtn.textContent;
            copyBtn.textContent = i18n.copied || 'Copied!';
            setTimeout(() => {
                copyBtn.textContent = prev;
            }, 1500);
        });
    });

    // Close on Escape
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && isOpen) {
            setOpen(false);
        }
    });

    renderMessages();
    updateSendState();
}

document.addEventListener('DOMContentLoaded', initAiChatWidget);
document.addEventListener('livewire:navigated', initAiChatWidget);
