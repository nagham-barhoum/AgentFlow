from fastapi import APIRouter

router = APIRouter(
    tags=["System"],
)


@router.get("/health")
def health_check():
    return {
        "status": "ok",
        "service": "ai-service",
    }


@router.get("/info")
def info():
    return {
        "name": "AI Business Assistant",
        "version": "0.1.0",
        "environment": "development",
    }