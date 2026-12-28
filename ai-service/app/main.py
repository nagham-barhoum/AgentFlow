from fastapi import FastAPI

from app.routers import chat, system


app = FastAPI(
    title="AI Business Assistant",
    version="0.1.0",
)

app.include_router(system.router)
app.include_router(chat.router)