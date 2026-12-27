// Respostas do Luigi: so regras e os numeros do painel, sem IA nem envio de dados.
(function (root, factory) {
    if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.assistantAnswer = factory();
    }
})(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    function answer(question, data) {
        // Sem acento e em minusculas: "Olá" e "ola" valem o mesmo.
        const q = question.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

        if (/\b(ola|oi|e ai)\b/.test(q)) {
            return 'Ola, ' + data.userName + '! Eu sou o Luigi. Se quiser, posso te mostrar dados do estoque ou te orientar sobre como evitar itens criticos.';
        }

        if (q.includes('bom dia')) {
            return 'Bom dia, ' + data.userName + '! Bora organizar esse estoque. Posso te informar metricas, categorias e riscos de estoque baixo.';
        }

        if (q.includes('boa tarde')) {
            return 'Boa tarde, ' + data.userName + '! Se quiser, posso resumir o estado atual do estoque e apontar itens que merecem atencao.';
        }

        if (q.includes('boa noite')) {
            return 'Boa noite, ' + data.userName + '! Posso te ajudar com um panorama rapido do inventario antes de encerrar o dia.';
        }

        if (q.includes('tudo bem') || q.includes('como voce esta')) {
            return 'Tudo certo por aqui, ' + data.userName + '. Estou de olho no estoque e pronto para ajudar.';
        }

        if (q.includes('quem e voce') || q.includes('quem e vc')) {
            return 'Sou o Luigi, seu assistente do painel. Eu respondo perguntas com base nos dados exibidos no sistema.';
        }

        if (q.includes('quem te criou') || q.includes('quem te desenvolveu') || q.includes('quem criou voce') || q.includes('quem desenvolveu o sistema') || q.includes('quem fez o sistema')) {
            return 'Este sistema foi desenvolvido por Patrick Souza, e eu faco parte da experiencia como assistente virtual do painel.';
        }

        if ((q.includes('como') || q.includes('fazer')) && (q.includes('estoque') && (q.includes('critico') || q.includes('baixo')))) {
            return 'Para evitar estoque critico, acompanhe os itens com menos de 5 unidades, defina uma quantidade minima por produto, revise os mais vendidos com frequencia e reponha antes da ruptura. Aqui no painel, vale monitorar os alertas em vermelho e a lista de estoque critico.';
        }

        if (q.includes('dica') || q.includes('melhorar estoque') || q.includes('organizar estoque')) {
            return 'Uma boa rotina e: revisar categorias com mais saida, acompanhar produtos em alerta, registrar entradas e saidas rapidamente e manter reposicao planejada para os itens mais importantes.';
        }

        if (q.includes('o que voce faz') || q.includes('como pode ajudar')) {
            return 'Posso responder sobre total de itens, produtos cadastrados, valor em estoque, categorias, estoque baixo e tambem dar orientacoes simples de operacao.';
        }

        if (q.includes('total') && q.includes('itens')) {
            return 'Atualmente o estoque tem ' + data.totalItems + ' itens no total.';
        }

        if (q.includes('baixo') || q.includes('critico')) {
            if (data.lowStock === 0) {
                return 'Boa noticia: nao ha produtos com estoque baixo neste momento.';
            }

            const names = data.lowStockProducts.length > 0 ? data.lowStockProducts.join(', ') : 'sem detalhes.';
            return 'Temos ' + data.lowStock + ' produtos com estoque baixo. Principais: ' + names + '.';
        }

        if (q.includes('categoria') && (q.includes('mais') || q.includes('destaque'))) {
            return 'A categoria com mais itens no momento e ' + (data.categories[0] || 'nenhuma ainda') + '.';
        }

        if (q.includes('valor')) {
            return 'O valor total estimado em estoque e ' + data.totalValue + '.';
        }

        if (q.includes('categorias')) {
            return 'Categorias cadastradas: ' + (data.categories.length ? data.categories.join(', ') : 'nenhuma ainda.') + '.';
        }

        if (q.includes('produtos')) {
            return 'No total existem ' + data.totalProducts + ' produtos cadastrados.';
        }

        if (q.includes('ajuda') || q.includes('socorro') || q.includes('me ajuda')) {
            return 'Claro. Tente me perguntar coisas como: total de itens, valor do estoque, categorias cadastradas, estoque baixo ou como evitar estoque critico.';
        }

        if (q.includes('obrigado') || q.includes('valeu')) {
            return 'Por nada! Se precisar, continuo por aqui acompanhando o painel com voce.';
        }

        return 'Posso ajudar com: saudacoes, total de itens, estoque baixo, valor total, categorias, produtos cadastrados e dicas para evitar estoque critico.';
    }

    return answer;
});
