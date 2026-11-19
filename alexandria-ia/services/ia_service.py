from groq import Groq

from config.settings import settings

class IAService:
    def __init__(self):

        self.client = Groq(api_key=settings.GROQ_API_KEY)

    def gerar_feedback(self, nota_final, questoes_erradas, conteudos_relacionados):
        if not questoes_erradas:
            prompt_erros = "O aluno acertou todas as questões do simulado! Parabenize-o pelo excelente desempenho."
        else:
            erros_formatados = "\n".join(questoes_erradas)
            prompt_erros = f"O aluno errou as seguintes questões:\n{erros_formatados}"

        conteudos_formatados = "\n".join([f"- {c['titulo']}" for c in conteudos_relacionados])

        prompt = f"""
        Você é um tutor de História amigável e motivador da plataforma educacional Alexandria.
        Analise o desempenho do aluno no simulado e gere um feedback construtivo, claro e direto em português.

        Nota final do aluno: {nota_final}
        {prompt_erros}

        Conteúdos recomendados da plataforma para revisão:
        {conteudos_formatados}

        Instruções:
        1. Comece avaliando a nota de forma encorajadora.
        2. Explique brevemente onde o aluno precisa focar com base nos erros (se houver).
        3. Recomende a leitura dos conteúdos listados acima para reforçar o aprendizado.
        4. Mantenha a resposta organizada em parágrafos curtos.
        """

        chat_completion = self.client.chat.completions.create(
            messages=[
                {
                    "role": "user",
                    "content": prompt,
                }
            ],
            model=settings.MODEL_NAME,
            temperature=0.7,
            max_tokens=600,
        )

        return chat_completion.choices[0].message.content


ia_service = IAService()