FROM python:3.13-slim
WORKDIR /repo/worker
COPY worker/requirements.txt worker/requirements-dev.txt ./
RUN pip install --no-cache-dir -r requirements-dev.txt
