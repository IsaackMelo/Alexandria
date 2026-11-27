from flask import Blueprint, jsonify, request

from services.chroma_service import chroma_service
from services.ia_service import IAIndisponivel, ia_service

feedback_bp = Blueprint('feedback_bp', __name__)


@feedback_bp.route('/corrigir-dissertativa', methods=['POST'])
def corrigir_dissertativa():
    """Recebe do site (comuns/corrigir-dissertativa.php) uma questão dissertativa respondida.

    Corpo: { enunciado, resposta_esperada, resposta_aluno }
    Devolve: { veredito: "certa" | "parcial" | "errada", explicacao }
    """
    dados = request.get_json(silent=True) or {}
    enunciado = str(dados.get("enunciado", "")).strip()
    esperada = str(dados.get("resposta_esperada", "")).strip()
    aluno = str(dados.get("resposta_aluno", "")).strip()
    if not enunciado or not esperada or not aluno:
        return jsonify({"erro": "Envie enunciado, resposta_esperada e resposta_aluno"}), 400

    try:
        correcao = ia_service.corrigir_dissertativa(enunciado[:4000], esperada[:4000], aluno[:6000])
    except IAIndisponivel as erro:
        return jsonify({"erro": str(erro)}), 503
    return jsonify(correcao), 200


@feedback_bp.route('/feedback', methods=['POST'])
def processar_feedback():
    """Recebe da API PHP (IAController::feedback) o resultado de um simulado.

    Corpo: { id_resultado, id_prova, acertos, total,
             respostas: [{ id_questao, enunciado, assunto, letra_marcada, letra_correta, texto_correto, acertou }] }
    """
    dados = request.get_json(silent=True)
    if not dados:
        return jsonify({"erro": "Dados inválidos ou ausentes"}), 400

    respostas = dados.get("respostas", [])

    erros, assuntos = [], []
    for resp in respostas:
        if resp.get("acertou"):
            continue
        marcada = resp.get("letra_marcada") or "em branco"
        erros.append(
            f"- {resp.get('enunciado', '')}\n"
            f"  Marcou: {marcada}. Correta: {resp.get('letra_correta')}) {resp.get('texto_correto') or ''}"
        )
        if resp.get("assunto"):
            assuntos.append(resp["assunto"])

    busca = " ".join(assuntos) if assuntos else "História do Brasil e História Geral"
    conteudos = chroma_service.buscar_conteudos_similares(busca, n_results=3)

    try:
        texto = ia_service.gerar_feedback(dados.get("acertos", 0), dados.get("total", len(respostas)), erros, conteudos)
    except IAIndisponivel as erro:
        return jsonify({"erro": str(erro)}), 503

    return jsonify({
        "feedback": texto,
        "conteudos_recomendados": [{"id_conteudo": c["id_conteudo"], "titulo": c["titulo"]} for c in conteudos],
    }), 200
