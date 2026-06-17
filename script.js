let transacoes = JSON.parse(localStorage.getItem('financas')) || [];
let editandoId = null;

const form = document.getElementById('formTransacao');
const listaReceitas = document.getElementById('listaReceitas');
const listaDespesas = document.getElementById('listaDespesas');
const totalReceita = document.getElementById('totalReceita');
const totalDespesa = document.getElementById('totalDespesa');
const totalSaldo = document.getElementById('totalSaldo');
const resultReceita = document.getElementById('resultReceita');
const resultDespesa = document.getElementById('resultDespesa');
const resultSaldo = document.getElementById('resultSaldo');
const inputValor = document.getElementById('valor');

function formatarInputValor(e) {
    let v = e.target.value.replace(/\D/g, '');
    if (v.length === 0) { e.target.value = ''; return; }
    v = v.padStart(3, '0');
    const inteiro = v.slice(0, -2).replace(/^0+/, '') || '0';
    const centavos = v.slice(-2);
    e.target.value = inteiro.replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ',' + centavos;
}

inputValor.addEventListener('input', formatarInputValor);

form.addEventListener('reset', () => {
    editandoId = null;
    form.querySelector('button[type="submit"]').textContent = 'Adicionar';
});

function salvar() {
    localStorage.setItem('financas', JSON.stringify(transacoes));
}

function formatarMoeda(valor) {
    return valor.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

function atualizarResumo() {
    const receitas = transacoes
        .filter(t => t.tipo === 'receita')
        .reduce((acc, t) => acc + t.valor, 0);

    const despesas = transacoes
        .filter(t => t.tipo === 'despesa')
        .reduce((acc, t) => acc + t.valor, 0);

    const saldo = receitas - despesas;

    totalReceita.textContent = formatarMoeda(receitas);
    totalDespesa.textContent = formatarMoeda(despesas);
    totalSaldo.textContent = formatarMoeda(saldo);

    resultReceita.textContent = formatarMoeda(receitas);
    resultDespesa.textContent = formatarMoeda(despesas);
    resultSaldo.textContent = formatarMoeda(saldo);
    resultSaldo.className = 'resultado-valor' + (saldo >= 0 ? ' positivo' : ' negativo');
}

function renderizarTabela(lista, dados, valorClass, tipo) {
    lista.innerHTML = '';

    if (dados.length === 0) {
        lista.innerHTML = '<tr><td colspan="5" class="sem-transacoes">Nenhuma transação</td></tr>';
        return;
    }

    dados.forEach(t => {
        const tr = document.createElement('tr');
        if (t.pago) tr.classList.add('pago');

        const statusLabel = t.pago
            ? (tipo === 'receita' ? 'Recebido' : 'Pago')
            : 'Pendente';
        const statusClass = t.pago
            ? (tipo === 'receita' ? 'recebido' : 'pago')
            : 'pendente';

        tr.innerHTML = `
            <td>${t.descricao}</td>
            <td>${t.categoria}</td>
            <td class="${valorClass}">${formatarMoeda(t.valor)}</td>
            <td><button class="btn-status ${statusClass}" data-id="${t.id}">${statusLabel}</button></td>
            <td class="acoes">
                <button class="btn-editar" data-id="${t.id}">Editar</button>
                <button class="btn-deletar" data-id="${t.id}">Excluir</button>
            </td>
        `;
        lista.appendChild(tr);
    });
}

function renderizar() {
    const receitas = transacoes.filter(t => t.tipo === 'receita');
    const despesas = transacoes.filter(t => t.tipo === 'despesa');

    renderizarTabela(listaReceitas, receitas, 'valor-positivo', 'receita');
    renderizarTabela(listaDespesas, despesas, 'valor-negativo', 'despesa');

    document.querySelectorAll('.btn-status').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = Number(btn.dataset.id);
            const t = transacoes.find(t => t.id === id);
            if (t) { t.pago = !t.pago; salvar(); renderizar(); }
        });
    });

    document.querySelectorAll('.btn-deletar').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = Number(btn.dataset.id);
            transacoes = transacoes.filter(t => t.id !== id);
            salvar();
            renderizar();
        });
    });

    document.querySelectorAll('.btn-editar').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = Number(btn.dataset.id);
            const t = transacoes.find(t => t.id === id);
            if (!t) return;
            editandoId = id;
            document.getElementById('descricao').value = t.descricao;
            document.getElementById('valor').value = t.valor.toFixed(2).replace('.', ',');
            inputValor.dispatchEvent(new Event('input'));
            document.getElementById('categoria').value = t.categoria;
            document.querySelector(`input[name="tipo"][value="${t.tipo}"]`).checked = true;
            document.getElementById('formTransacao').querySelector('button[type="submit"]').textContent = 'Atualizar';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    });

    atualizarResumo();
}

form.addEventListener('submit', (e) => {
    e.preventDefault();

    const descricao = document.getElementById('descricao').value.trim();
    const valor = parseFloat(document.getElementById('valor').value.replace(/\./g, '').replace(',', '.'));
    const categoria = document.getElementById('categoria').value;
    const tipo = document.querySelector('input[name="tipo"]:checked').value;

    if (!descricao || !valor || !categoria) return;

    if (editandoId) {
        const idx = transacoes.findIndex(t => t.id === editandoId);
        if (idx !== -1) {
            transacoes[idx] = { ...transacoes[idx], descricao, valor, categoria, tipo };
        }
        editandoId = null;
        form.querySelector('button[type="submit"]').textContent = 'Adicionar';
    } else {
        transacoes.push({ id: Date.now(), descricao, valor, categoria, tipo, pago: false });
    }

    salvar();
    form.reset();
    document.querySelector('input[name="tipo"][value="receita"]').checked = true;
    renderizar();
});

renderizar();
