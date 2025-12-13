from flask import Flask, request, jsonify
import joblib
import numpy as np
import os
from rules import evaluate_rules
from symptoms import get_symptom_catalog
from rules import evaluate_rules
from io import BytesIO
import urllib.request
import pandas as pd

# Image-model dependencies (optional)
try:
    import torch
    import torchvision.transforms as T
    from PIL import Image
except ImportError as e:
    torch = None
    T = None
    Image = None
    print(f"Image model dependencies not available: {e}")

app = Flask(__name__)

# Load the model at startup
MODEL_PATH = os.path.join(os.path.dirname(__file__), 'models', 'logistic_regression.joblib')
IMAGE_MODEL_PATH = os.path.join(
    os.path.dirname(__file__),
    'models',
    'resnet18_covid_images.pt',  # preferred filename
)

model = None
image_model = None
image_transform = None

try:
    model = joblib.load(MODEL_PATH)
    print(f"Model loaded successfully from {MODEL_PATH}")
except Exception as e:
    print(f"Error loading model: {e}")

# Load image model (ResNet18)
if torch is not None and T is not None and Image is not None:
    try:
        # Allow an env var override for the image model filename and try common names.
        env_name = os.environ.get('IMAGE_MODEL_FILENAME')
        candidate_names = []
        if env_name:
            candidate_names.append(env_name)
        candidate_names.extend(['resnet18_covid_images.pt', 'resnet18_image_classifier.pt'])

        tried_paths = []
        loaded = False
        for name in dict.fromkeys(candidate_names):
            path = os.path.join(os.path.dirname(__file__), 'models', name)
            tried_paths.append(path)
            if os.path.isfile(path):
                obj = torch.load(path, map_location='cpu')

                # Handle checkpoint dict saved by training script
                if isinstance(obj, dict) and 'model_state_dict' in obj:
                    from torchvision import models as _models
                    classes = obj.get('classes', [])
                    num_classes = len(classes) if classes else obj.get('num_classes', 2)
                    m = _models.resnet18(weights=None)
                    in_features = m.fc.in_features
                    m.fc = torch.nn.Linear(in_features, num_classes)
                    m.load_state_dict(obj['model_state_dict'])
                    image_model = m
                else:
                    # Assume it's a full serialized model object
                    image_model = obj

                image_model.eval()
                loaded = True
                image_model_path_used = path
                break

        if not loaded:
            raise FileNotFoundError(f"None of image model files found: {tried_paths}")

        image_transform = T.Compose([
            T.Resize(256),
            T.CenterCrop(224),
            T.ToTensor(),
            T.Normalize(mean=[0.485, 0.456, 0.406],
                        std=[0.229, 0.224, 0.225]),
        ])
        print(f"Image model loaded successfully from {IMAGE_MODEL_PATH}")
    except Exception as e:
        print(f"Error loading image model: {e}")

@app.route('/health', methods=['GET'])
def health():
    """Health check endpoint"""
    return jsonify({
        'status': 'healthy',
        'model_loaded': model is not None,
        'image_model_loaded': image_model is not None,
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

def _run_image_model(img):
    """Shared helper to run the ResNet18 model on a PIL image"""
    global image_model, image_transform, torch

    if image_model is None or image_transform is None or torch is None:
        raise RuntimeError("Image model not available")

    tensor = image_transform(img).unsqueeze(0) # shape: (1, C, H, W)
    with torch.no_grad():
        outputs = image_model(tensor)
        probs = torch.softmax(outputs, dim=1)
        top_prob, top_idx = probs.max(dim=1)

    prediction = int(top_idx.item())
    probability = float(top_prob.item())

    return {
        'prediction': prediction,
        'probability': probability,
        'probabilities': probs.squeeze(0).tolist(),
        'model': 'resnet18',
    }

@app.route('/image/predict', methods=['POST'])
def predict_image():
    """Predict image-based classification using ResNet18"""
    if image_model is None or image_transform is None or torch is None or Image is None:
        return jsonify({'error': 'Image model not available'}), 500

    if 'image' not in request.files:
        return jsonify({'error': 'Missing image file (field name: image)'}), 400

    file = request.files['image']
    if file.filename == '':
        return jsonify({'error': 'Empty filename'}), 400

    try:
        img = Image.open(file.stream).convert('RGB')
    except Exception as e:
        return jsonify({'error': f'Invalid image file: {e}'}), 400

    try:
        result = _run_image_model(img)
        return jsonify(result), 200
    except Exception as e:
        return jsonify({'error': str(e)}), 400

@app.route('/image/predict-url', methods=['POST'])
def predict_image_url():
    """Predict image-based classification from a remote URL using ResNet18"""
    if image_model is None or image_transform is None or torch is None or Image is None:
        return jsonify({'error': 'Image model not available'}), 500

    data = request.get_json(silent=True) or {}
    url = data.get('url')
    if not url:
        return jsonify({'error': 'Missing "url" in JSON body'}), 400

    try:
        # Use a browser-like user agent and accept header to avoid 403 blocks
        req = urllib.request.Request(
            url,
            headers={
                'User-Agent': 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 '
                              '(KHTML, like Gecko) Chrome/120.0 Safari/537.36',
                'Accept': 'image/*,*/*;q=0.8',
            },
        )
        with urllib.request.urlopen(req, timeout=15) as resp:
            content_type = resp.headers.get('Content-Type', '')
            if not content_type.startswith('image/'):
                return jsonify({'error': f'URL does not point to an image (Content-Type: {content_type})'}), 400

            img_bytes = resp.read()
    except Exception as e:
        return jsonify({'error': f'Failed to download image: {e}'}), 400

    try:
        img = Image.open(BytesIO(img_bytes)).convert('RGB')
    except Exception as e:
        return jsonify({'error': f'Invalid image data: {e}'}), 400

    try:
        result = _run_image_model(img)
        result['source_url'] = url
        return jsonify(result), 200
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



DATA_STATS_PATH = os.environ.get(
    "DATA_STATS_PATH",
    os.path.join(os.path.dirname(__file__), "Covid Data.csv"),
)

_data_stats_cache = None


def compute_data_stats():
    """Load the dataset with pandas and return a JSON-serializable stats dict."""
    global _data_stats_cache

    if _data_stats_cache is not None:
        return _data_stats_cache

    if not os.path.isfile(DATA_STATS_PATH):
        raise FileNotFoundError(f"Dataset not found at {DATA_STATS_PATH}")

    df = pd.read_csv(DATA_STATS_PATH)

    numeric_summary = df.describe(include=[np.number]).to_dict()
    categorical_summary = df.select_dtypes(include=["object", "category"]).describe().to_dict() \
        if not df.select_dtypes(include=["object", "category"]).empty else {}

    _data_stats_cache = {
        "n_rows": int(df.shape[0]),
        "n_columns": int(df.shape[1]),
        "columns": list(df.columns),
        "numeric_summary": numeric_summary,
        "categorical_summary": categorical_summary,
    }

    return _data_stats_cache

@app.route("/data-stats", methods=["GET"])
def data_stats():
    """Return basic dataset statistics computed with pandas.

    Response shape (consumed by Laravel):
    - success: bool
    - stats:  dict with keys n_rows, n_columns, columns, numeric_summary, categorical_summary
    - error:  string (only present when success is False)
    """
    try:
        stats = compute_data_stats()
        return jsonify({"success": True, "stats": stats}), 200
    except Exception as e:
        return jsonify({"success": False, "error": str(e)}), 500

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000, debug=True)
