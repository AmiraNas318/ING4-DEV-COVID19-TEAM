# Use official Python image
FROM python:3.9-slim

# Set working directory
WORKDIR /app

# Copy requirements and install
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

# Copy the rest of the code
COPY . .

# Expose port 8080 (Cloud Run default)
EXPOSE 8080

# CRITICAL FIX: Use gunicorn for Flask, not uvicorn
# --bind :8080 : Listen on port 8080
# --workers 1 : Start 1 worker process
# --threads 8 : Allow 8 threads (good for I/O like model loading)
# main:app : Look in 'main.py' for the 'app' object
CMD ["gunicorn", "--bind", ":8080", "--workers", "1", "--threads", "8", "--timeout", "0", "main:app"]