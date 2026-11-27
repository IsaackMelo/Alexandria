import chromadb

from config.settings import settings


class ChromaService:
    """Índice de busca com o texto das aulas (preenchido pelo indexar.py).

    Usa o modelo de embeddings padrão do ChromaDB (all-MiniLM-L6-v2), que roda localmente.
    """

    def __init__(self):
        self.client = chromadb.PersistentClient(
            path=settings.CHROMA_PERSIST_DIRECTORY,
            settings=chromadb.config.Settings(anonymized_telemetry=False),  # não envia estatísticas de uso
        )
        self.collection = self.client.get_or_create_collection(name="alexandria_conteudos")

    def indexar(self, conteudos):
        ids, documentos, metadados = [], [], []
        for c in conteudos:
            texto = "\n\n".join(filter(None, [c.get("titulo_conteudo"), c.get("resumo_conteudo"), c.get("texto")]))
            if not texto:
                continue
            ids.append(f"conteudo-{c['id_conteudo']}")
            documentos.append(texto)
            metadados.append({
                "id_conteudo": int(c["id_conteudo"]),
                "titulo": c.get("titulo_conteudo") or "",
                "assunto": c.get("assunto_conteudo") or "",
            })
        if ids:
            self.collection.upsert(ids=ids, documents=documentos, metadatas=metadados)
        return len(ids)

    def buscar_conteudos_similares(self, query_text, n_results=2):
        if self.collection.count() == 0:
            return []
        resultados = self.collection.query(query_texts=[query_text], n_results=min(n_results, self.collection.count()))

        conteudos = []
        docs = (resultados.get("documents") or [[]])[0]
        metadatas = (resultados.get("metadatas") or [[]])[0]
        for i, doc in enumerate(docs):
            meta = metadatas[i] if i < len(metadatas) else {}
            conteudos.append({
                "id_conteudo": meta.get("id_conteudo"),
                "titulo": meta.get("titulo", "Conteúdo"),
                "trecho": doc[:1500],
            })
        return conteudos


chroma_service = ChromaService()
