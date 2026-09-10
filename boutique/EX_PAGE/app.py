from flask import Flask, jsonify

app = Flask(__name__)

@app.route('/recommend/<int:user_id>/<int:product_id>', methods=['GET'])
def recommend(user_id, product_id):
    # Simuler des recommandations
    recommendations = [
        {"p_id": 1, "p_name": "Produit 1", "p_current_price": 29.99, "p_featured_photo": "image1.jpg"},
        {"p_id": 2, "p_name": "Produit 2", "p_current_price": 19.99, "p_featured_photo": "image2.jpg"}
    ]
    return jsonify(recommendations)

if __name__ == '__main__':
    app.run(port=5001)
