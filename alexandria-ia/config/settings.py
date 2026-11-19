import os
from dotenv import load_dotenv

load_dotenv()

class Settings:
    GROQ_API_KEY = os.getenv("GROQ_API_KEY")  # Não cole a chave real aqui
    CHROMA_DB_PATH = "./chroma_db"
    MODEL_NAME = "llama-3.3-70b-versatile"

settings = Settings()