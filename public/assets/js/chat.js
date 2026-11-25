document.addEventListener("DOMContentLoaded", function () {
    const savedName = localStorage.getItem("das_chat_username");
    const nameInput = document.getElementById("username");
    if (savedName && nameInput) {
        nameInput.value = savedName;
    }

    loadMessages();
    setInterval(loadMessages, 3000);
});

function handleKeyPress(event) {
    if (event.key === "Enter") {
        event.preventDefault();
        sendMessage();
    }
}

function sendMessage() {
    const usernameEl = document.getElementById("username");
    const messageEl = document.getElementById("message");
    const username = usernameEl.value.trim();
    const message = messageEl.value.trim();

    if (username === "" || message === "") {
        return;
    }

    localStorage.setItem("das_chat_username", username);
    const sendBtn = document.getElementById("chatSendBtn");
    if (sendBtn) {
        sendBtn.classList.add("das-btn-skeleton");
        sendBtn.disabled = true;
    }

    fetch("/DAS/api/chat/send", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "username=" + encodeURIComponent(username) + "&message=" + encodeURIComponent(message)
    }).then(function () {
        if (sendBtn) {
            sendBtn.classList.remove("das-btn-skeleton");
            sendBtn.disabled = false;
        }
        messageEl.value = "";
        loadMessages();
    }).catch(function () {
        if (sendBtn) {
            sendBtn.classList.remove("das-btn-skeleton");
            sendBtn.disabled = false;
        }
    });
}

function loadMessages() {
    fetch("/DAS/api/chat/messages")
        .then(function (response) { return response.text(); })
        .then(function (data) {
            const box = document.getElementById("chat-box");
            if (data.trim() === "") {
                box.innerHTML = '<div class="das-empty-state my-auto border-0 bg-transparent"><i class="fa-regular fa-comments"></i><p class="mb-0">No messages yet. Start the conversation below.</p></div>';
                return;
            }
            const shouldScroll = box.scrollHeight - box.scrollTop - box.clientHeight < 60;
            box.innerHTML = data;
            if (shouldScroll) {
                box.scrollTop = box.scrollHeight;
            }
        });
}
