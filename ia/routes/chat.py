from flask import Blueprint, jsonify, request

from config.settings import settings
from services.chroma_service import chroma_service
from services.ia_service import ArquivoInvalido, IAIndisponivel, ia_service

chat_bp = Blueprint('chat_bp', __name__)


@chat_bp.route('/modelos', methods=['GET'])
def modelos():
    """Modelos que o Chat oferece ao aluno."""
    return jsonify({"padrao": settings.MODELO, "modelos": [{"id": id_modelo, **info} for id_modelo, info in settings.MODELOS.items()]})


@chat_bp.route('/chat', methods=['POST'])
def conversar():
    """
    Corpo: { mensagem, historico: [{ autor: "usuario" | "ia", texto }], modelo?,
             anexo?: { tipo: "pdf" | "imagem", nome, mime, base64 } }
    """
    dados = request.get_json(silent=True) or {}
    mensagem = str(dados.get("mensagem", "")).strip()
    if not mensagem:
        return jsonify({"erro": "Mensagem vazia"}), 400

    anexo = dados.get("anexo") or None
    if anexo and (anexo.get("tipo") not in ("pdf", "imagem") or not anexo.get("base64")):
        return jsonify({"erro": "Anexo inválido"}), 400

    historico = dados.get("historico") or []
    conteudos = chroma_service.buscar_conteudos_similares(mensagem, n_results=2)
    try:
        resultado = ia_service.responder_chat(mensagem, historico[-10:], conteudos,
                                              modelo=dados.get("modelo"), anexo=anexo)
    except ArquivoInvalido as erro:
        return jsonify({"erro": str(erro), "erro_do_arquivo": True}), 422
    except IAIndisponivel as erro:
        return jsonify({"erro": str(erro)}), 503

    return jsonify({
        "resposta": resultado["resposta"],
        "modelo": resultado["modelo"],
        "nome_modelo": settings.MODELOS.get(resultado["modelo"], {}).get("nome", resultado["modelo"]),
        "texto_anexo": resultado["texto_anexo"],
        "conteudos_recomendados": [{"id_conteudo": c["id_conteudo"], "titulo": c["titulo"]} for c in conteudos],
    }), 200
