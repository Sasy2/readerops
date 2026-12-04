{{-- ReaderOps override of Boost's deployments guideline: the API is hosted on Render (#242). --}}
# Deployment

- The API runs on Render as a Docker image built from `server/Dockerfile`, deployed from `main` (#242). Keep host-specific setup in `Dockerfile` and `docker/`, never in app code. See README > Deploying the API (Render).
- Production-only behaviour (HTTPS redirect, trusted proxies, rate limits) is configured through `.env`. See README > Who can call the API.
