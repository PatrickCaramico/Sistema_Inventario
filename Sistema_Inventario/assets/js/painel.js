(function () {
    'use strict';

    const data = JSON.parse(document.getElementById('panelData').textContent);

    // ----- Contador da sessao -----
    const countdown = document.getElementById('sessionCountdown');
    const timeout = Number(countdown.dataset.seconds) * 1000;
    const ACTIVITY_KEY = 'inventario_ultima_atividade';
    let lastActivity = Date.now();
    try {
        localStorage.setItem(ACTIVITY_KEY, String(lastActivity));
    } catch { /* sem armazenamento: o contador vale so para esta aba */ }

    // Usar outra aba tambem renova a sessao no servidor.
    window.addEventListener('storage', function (event) {
        if (event.key === ACTIVITY_KEY) {
            lastActivity = Math.max(lastActivity, Number(event.newValue) || 0);
        }
    });

    const timer = setInterval(updateCountdown, 1000);
    updateCountdown();

    function updateCountdown() {
        const seconds = Math.max(0, Math.ceil((lastActivity + timeout - Date.now()) / 1000));
        countdown.textContent = String(Math.floor(seconds / 60)).padStart(2, '0') + ':' + String(seconds % 60).padStart(2, '0');

        if (seconds === 0) {
            clearInterval(timer);
            const form = document.getElementById('logoutForm');
            form.elements.reason.value = 'timeout';
            form.submit();
        }
    }

    // ----- Confirmacao e envio unico -----
    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (form.method !== 'post') {
            return;
        }
        if (form.dataset.sent || (form.dataset.confirm && !window.confirm(form.dataset.confirm))) {
            event.preventDefault();
            return;
        }
        form.dataset.sent = 'true';
    });

    // Voltar pelo navegador pode trazer a pagina com os formularios ja marcados.
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('form[data-sent]').forEach(function (form) {
            delete form.dataset.sent;
        });
    });

    // ----- Janela de cadastro -----
    const dialog = document.querySelector('dialog.modal');
    if (dialog) {
        dialog.removeAttribute('open');
        dialog.showModal();

        dialog.addEventListener('click', function (event) {
            if (event.target.closest('[data-close]')) {
                event.preventDefault();
                dialog.close();
            }
        });

        dialog.addEventListener('close', function () {
            const opener = findOpener(new URLSearchParams(location.search));
            history.replaceState(null, '', dialog.dataset.closeUrl);
            dialog.remove();
            opener?.focus();
        });
    }

    /** Link que abriu a janela, para devolver o foco a ele. */
    function findOpener(current) {
        const key = ['edit', 'edit_usuario', 'novo', 'novo_usuario'].find((name) => current.has(name));
        return Array.from(document.querySelectorAll('.main a[href]')).find(function (link) {
            return new URL(link.href).searchParams.get(key) === current.get(key);
        });
    }

    // ----- Grafico -----
    // Espera o "load": se o Chart.js demorar ou falhar, o resto da pagina ja funciona.
    window.addEventListener('load', function () {
        const canvas = document.getElementById('categoryChart');
        if (!canvas) {
            return;
        }
        if (typeof Chart === 'undefined' || data.categories.length === 0) {
            canvas.closest('.chart-panel').hidden = true;
            return;
        }

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: data.categories,
                datasets: [{
                    label: 'Quantidade em estoque',
                    data: data.quantities,
                    backgroundColor: '#2e8ae6',
                    borderRadius: 8,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
            },
        });
    });

    // ----- Assistente Luigi -----
    const toggle = document.getElementById('assistantToggle');
    const panel = document.getElementById('assistantPanel');
    const input = document.getElementById('assistantInput');
    const messages = document.getElementById('assistantMessages');
    const suggestions = document.getElementById('assistantSuggestions');

    function addMessage(text, type) {
        const message = document.createElement('div');
        message.className = 'assistant-msg ' + type;
        message.textContent = text;
        messages.appendChild(message);
        messages.scrollTop = messages.scrollHeight;
    }

    function openAssistant() {
        panel.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        suggestions.classList.add('show');
        if (!messages.hasChildNodes()) {
            addMessage('Oi, ' + data.userName + '. Eu sou o Luigi e posso ajudar com estoque, categorias, metricas e boas praticas do painel.', 'bot');
        }
        input.focus();
    }

    function hideAssistant() {
        panel.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
    }

    function ask(question) {
        const text = question.trim();
        if (text) {
            addMessage(text, 'user');
            addMessage(assistantAnswer(text, data), 'bot');
        }
        input.value = '';
        input.focus();
    }

    toggle.addEventListener('click', function () {
        if (panel.hidden) {
            openAssistant();
        } else {
            hideAssistant();
        }
    });

    // O X tambem apaga a conversa; Esc e o botao do Luigi so escondem.
    document.getElementById('assistantClose').addEventListener('click', function () {
        messages.replaceChildren();
        input.value = '';
        hideAssistant();
    });

    panel.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            hideAssistant();
        }
    });

    messages.addEventListener('click', function () {
        suggestions.classList.toggle('show');
    });

    input.addEventListener('focus', function () {
        suggestions.classList.add('show');
    });

    suggestions.addEventListener('click', function (event) {
        const button = event.target.closest('[data-question]');
        if (button) {
            ask(button.dataset.question);
        }
    });

    document.getElementById('assistantForm').addEventListener('submit', function (event) {
        event.preventDefault();
        ask(input.value);
    });
})();
