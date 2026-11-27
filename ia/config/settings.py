import os

from dotenv import load_dotenv

# Lê ia/.env (fora do Git). Modelo: ia/.env.example
load_dotenv(os.path.join(os.path.dirname(__file__), "..", ".env"))


class Settings:
    # Chave da API do Groq (gratuita em https://console.groq.com/keys). Não cole a chave aqui: use o ia/.env.
    GROQ_API_KEY = os.getenv("GROQ_API_KEY", "")

    # Modelos que o aluno pode escolher no Chat (id no Groq -> nome na tela e se lê imagens).
    # O Groq aposenta modelos de tempos em tempos: atualize aqui e em comuns/chatai.php ($modelos_ia).
    MODELOS = {
        "openai/gpt-oss-120b": {"nome": "GPT-OSS 120B", "imagem": False},
        "qwen/qwen3.8-27b": {"nome": "Qwen 3.8 27B", "imagem": True},
    }

    # Modelo padrão (feedback do simulado e chat quando o aluno não escolhe).
    MODELO = os.getenv("IA_MODELO", "openai/gpt-oss-120b")

    # Modelo usado quando a mensagem tem imagem e o modelo escolhido não lê imagens.
    MODELO_IMAGEM = os.getenv("IA_MODELO_IMAGEM", "qwen/qwen3.8-27b")

    # Quanto texto de um PDF anexado entra na pergunta (caracteres).
    LIMITE_TEXTO_PDF = int(os.getenv("IA_LIMITE_TEXTO_PDF", "30000"))

    # Endereço da API PHP (usado pelo indexar.py para buscar o texto das aulas).
    API_URL = os.getenv("ALEXANDRIA_API_URL", "http://localhost/Alexandria-main/api")

    # Pasta do índice de busca (ChromaDB).
    CHROMA_PERSIST_DIRECTORY = os.getenv("CHROMA_DIR", os.path.join(os.path.dirname(__file__), "..", "chroma_db"))


settings = Settings()
