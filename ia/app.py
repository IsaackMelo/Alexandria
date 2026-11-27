from flask import Flask, jsonify

from routes.chat import chat_bp
from routes.feedback import feedback_bp

app = Flask(__name__)
app.json.ensure_ascii = False

app.register_blueprint(feedback_bp)
app.register_blueprint(chat_bp)


@app.get('/saude')
def saude():
    return jsonify({"ok": True})


if __name__ == '__main__':
    # Só escuta na própria máquina: quem fala com a IA é a API PHP.
    app.run(host='127.0.0.1', port=5000, debug=True)
