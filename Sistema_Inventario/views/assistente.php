<button class="assistant-fab" id="assistantToggle" type="button" aria-label="Assistente Luigi" aria-expanded="false" aria-controls="assistantPanel">
    <img src="assets/images/Imagem.png" alt="">
    <span>Luigi</span>
</button>

<section class="assistant-panel" id="assistantPanel" aria-labelledby="assistantTitle" hidden>
    <header>
        <h2 id="assistantTitle">Luigi - Assistente</h2>
        <button type="button" id="assistantClose" aria-label="Fechar assistente">X</button>
    </header>
    <div class="assistant-messages" id="assistantMessages" role="log" tabindex="0" aria-label="Conversa com o Luigi">
    </div>
    <div class="assistant-suggestions" id="assistantSuggestions">
        <button type="button" class="assistant-suggestion" data-question="Ola">Ola</button>
        <button type="button" class="assistant-suggestion" data-question="Qual o total de itens?">Total de itens</button>
        <button type="button" class="assistant-suggestion" data-question="Quais categorias existem?">Categorias</button>
        <button type="button" class="assistant-suggestion" data-question="Como evitar estoque critico?">Evitar estoque critico</button>
        <button type="button" class="assistant-suggestion" data-question="Quem desenvolveu o sistema?">Quem desenvolveu?</button>
    </div>
    <form id="assistantForm" class="assistant-form">
        <input type="text" id="assistantInput" aria-label="Pergunta para o Luigi" autocomplete="off" placeholder="Ex: qual categoria tem mais itens?" required>
        <button class="btn btn-primary" type="submit">Enviar</button>
    </form>
</section>
