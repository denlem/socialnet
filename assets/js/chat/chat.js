function scrollChatToBottom(elemId) {
    const anchor = document.getElementById(elemId);
    if (anchor) {
        anchor.scrollIntoView({ behavior: "smooth" });
    }
}

function appendBeforeChatMessage(content)
{
    let randomId = "chat_message_" + quickRandomId(),
        chatMessage = `
        <div id="`+randomId+`" class="personal-chat__message personal-chat__message_my">
            <time class="personal-chat__time" datetime="2012-12-23T08:23:11+07:00">9:53</time>
            <div class="personal-chat__message-block">
                <div class="personal-chat__message-block-content">
                    <p>` + content + `</p>
                </div>
            </div>
            <img class="personal-chat__img" src="` + userData.imageSmallUrl + `"
                 alt="user img">
        </div>`;

    $("#personal_chat_content").append(chatMessage);
    scrollChatToBottom(randomId);
    $("#chat_input_text").val();
}

document.addEventListener("DOMContentLoaded", function () {
    $("#chat_input_send_button").on("click", function () {
        let content = $("#chat_input_text").val(),
            userRecipient = $("#user_recipient").val();
        if (content === '') {
            return;
        }
        $.ajax({
            url: "/chat_message/send",
            type: "POST",
            data: {"content": content, "uid": userRecipient},
            // data: {"room": chatRoom, "content": content, "uid": userRecipient},
            success: function (response) {
                if (response.success) {
                    appendBeforeChatMessage(content);
                    $("#chat_input_text").val("");
                }
            },
            error: function (xhr, status, error) {
                var errorMessage;
                try {
                    let response = JSON.parse(xhr.responseText);
                    errorMessage = response.message || "Неизвестная ошибка";
                } catch (e) {
                    errorMessage = xhr.responseText;
                }
                alert("Ошибка: " + errorMessage);
            }
        });
    });
    let lastMessageId = $("#personal_chat_content div.personal-chat__message:last").attr("id");
    scrollChatToBottom(lastMessageId);
});