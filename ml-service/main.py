from flask import Flask, request, jsonify
import joblib
import numpy as np
import os
from rules import evaluate_rules
from symptoms import get_symptom_catalog
from rules import evaluate_rules

app = Flask(__name__)

# Load the model at startup
MODEL_PATH = os.path.join(os.path.dirname(__file__), 'models', 'logistic_regression.joblib')
model = None

try:
    model = joblib.load(MODEL_PATH)
    print(f"Model loaded successfully from {MODEL_PATH}")
except Exception as e:
    print(f"Error loading model: {e}")

@app.route('/health', methods=['GET'])
def health():
    """Health check endpoint"""
    return jsonify({
        'status': 'healthy',
        'model_loaded': model is not None
    }), 200

@app.route('/symptoms', methods=['GET'])
def list_symptoms():
    """Return the supported symptoms and their allowed values."""
    return jsonify(get_symptom_catalog()), 200

@app.route('/predict', methods=['POST'])
def predict():
    """Predict COVID classification"""
    if model is None:
        return jsonify({'error': 'Model not loaded'}), 500
    
    try:
        # Get JSON data from request
        data = request.get_json()
        
        if not data or 'features' not in data:
            return jsonify({'error': 'Missing features in request body'}), 400
        
        # Convert features to numpy array
        try:
            features = np.array(data['features'], dtype=float).reshape(1, -1)
        except Exception as conv_err:
            return jsonify({'error': f'Invalid feature values: {conv_err}'}), 400
        # Make prediction
        prediction = model.predict(features)
        prediction_proba = model.predict_proba(features)
        
        return jsonify({
            'prediction': int(prediction[0]),
            'probability': {
                'class_0': float(prediction_proba[0][0]),
                'class_1': float(prediction_proba[0][1])
            }
        }), 200
        
    except Exception as e:
        return jsonify({'error': str(e)}), 400

@app.route('/rules/evaluate', methods=['POST'])
def evaluate_rules_endpoint():
    """Rule-based triage before AI"""
    try:
        data = request.get_json() or {}
        patient = data.get('patient')
        if not patient:
            return jsonify({'error': 'Missing patient payload'}), 400

        result = evaluate_rules(patient)
        return jsonify(result), 200
    except Exception as e:
        return jsonify({'error': str(e)}), 400

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000, debug=True)
