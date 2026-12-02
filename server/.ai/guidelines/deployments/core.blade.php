{{-- ReaderOps override of Boost's deployments guideline: hosting is not chosen yet. --}}
# Deployment

- Hosting for this API is not decided yet. Do not add configuration or code for a specific host, and do not recommend one; raise it as a question instead.
- Production-only behaviour (HTTPS redirect, trusted proxies, rate limits) is configured through `.env`. See README > Who can call the API.
