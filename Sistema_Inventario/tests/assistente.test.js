const test = require('node:test');
const assert = require('node:assert/strict');
const answer = require('../assets/js/assistente.js');

const data = {
    userName: 'Ana', totalItems: 51, totalProducts: 5, lowStock: 1, totalValue: 'R$ 10,00',
    lowStockProducts: ['Mouse (1)'], categories: ['Cabos', 'Mouses'],
};

test('responde com os dados do painel, com ou sem acento', () => {
    assert.match(answer('Olá', data), /^Ola, Ana!/);
    assert.match(answer('Qual o total de itens?', data), /51 itens/);
    assert.match(answer('Quais categorias existem?', data), /Cabos, Mouses/);
    assert.match(answer('Qual categoria tem mais itens?', data), /Cabos/);
    assert.match(answer('Como evitar estoque crítico?', data), /^Para evitar/);
});

test('saudacao so vale como palavra inteira', () => {
    assert.match(answer('Há dois itens com estoque baixo?', data), /Mouse \(1\)/);
});
