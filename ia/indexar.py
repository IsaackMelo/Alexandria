"""Preenche o índice de busca da IA com o texto das aulas do banco.

Rode com o Apache e o MySQL ligados, sempre que as aulas mudarem:
    python indexar.py
"""
import requests

from config.settings import settings
from services.chroma_service import chroma_service


def main():
    url = settings.API_URL.rstrip("/") + "/ia/conteudos"
    resposta = requests.get(url, timeout=30)
    resposta.raise_for_status()
    total = chroma_service.indexar(resposta.json())
    print(f"{total} conteúdos indexados a partir de {url}")


if __name__ == "__main__":
    main()
