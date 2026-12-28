from pydantic import BaseModel, ConfigDict, Field
from typing import Literal

type Language = Literal["ar", "en"]

class ChatRequest(BaseModel):
    model_config = ConfigDict(
        str_strip_whitespace=True,
        extra="forbid",
    )

    message: str = Field(min_length=1, max_length=4000)
    conversation_id: str | None = Field(
        default=None,
        min_length=1,
        max_length=100,
    )
    language: Language = "ar"


class ChatResponse(BaseModel):
    reply: str
    conversation_id: str | None = None
    language: Language