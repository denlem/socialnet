var FormNotificator = {
    success: function (message) {
        $("#system_notification").attr("class", "s_notification_success");
        $("#system_notification").text(message);
        $("#system_notification").show("slow");
    },

    alert: function (message) {
        $("#system_notification").attr("class", "s_notification_alert");
        $("#system_notification").text(message);
        $("#system_notification").show("slow");
    },

    hide: function () {
        $("#system_notification").hide("slow");
        $("#system_notification").text("");
    }
}
document.addEventListener("DOMContentLoaded", function () {
    $('#upload').on('change', function (event) {
        let file = event.target.files[0];

        if (!file) return; // Если файл не выбран, ничего не делаем

        // Проверяем, является ли файл изображением
        if (!file.type.startsWith('image/')) {
            alert('Выберите изображение!');
            return;
        }

        let reader = new FileReader();

        reader.onload = function (e) {
            // Устанавливаем загруженное изображение как фон
            $('.photoBlock_photo__photo__wSkLP').css('background-image', `url(${e.target.result})`);
        };
        reader.readAsDataURL(file); // Читаем файл и конвертирует в Base64 (DataURL)

        FormNotificator.hide();
        $("#save_image, #user_delete_image").show("slow");
        // $('#upload').val("");
        // console.log('dsfsdh-------');
        // $("#controls_image_block").show("slow");
    });

    $("#user_delete_image").on("click", function () {
        if (confirm('Вы действительно хотите безвозвратно удалить свое изображение?')) {
            $.ajax({
                url: '/private/settings/delete-photo', // URL на сервере
                type: 'POST',
                processData: false,
                contentType: false,
                success: function (response) {
                    if (response.success) {
                        // Обновляем превью изображения
                        $('.photoBlock_photo__photo__wSkLP')
                            .css('background-image', 'url(' + controlElements['noImageUrl'] + ')');
                        document.getElementById("upload").value = "";
                        $("#save_image, #user_delete_image").hide("slow");
                        FormNotificator.success('Изображение успешно удалено!');
                    } else {
                        FormNotificator.alert('Ошибка удаления');
                    }
                },
                error: function (response) {
                    FormNotificator.alert('Ошибка удаления');
                }
            });
        }
    });

    $("#save_image").on("click", function () {
        let formData = new FormData();
        let fileInput = document.getElementById("upload"); // Получаем input
        let file = fileInput.files[0]; // Берем файл

        if (!file) {
            alert("Выберите файл перед загрузкой!");

            return;
        }
        // Отображение имени файла
        // $('#photo_file_name.photoBlock_photo__filename').text(file.name).show();

        formData.append('photo', file);

        $.ajax({
            url: '/private/settings/upload-photo', // URL на сервере
            // url: '/private/settings/save', // URL на сервере
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.success) {
                    $("#save_image").hide("slow");
                    FormNotificator.success('Изображение успешно установлено!');
                } else {
                    FormNotificator.alert('Ошибка при загрузке файла. ' + response.message);
                }
            },
            error: function (response) {
                FormNotificator.alert('Ошибка при загрузке файла. ' + response.message);
            }
        });
    });

    $("#save_settings").on("click", function () {
        let formData = {
            username: $("#username").val(),
            email: $("#email").val(),
            password: $("#currentPassword").val(),
            newPassword: $("#newPassword").val()
        };

        $.ajax({
            url: "/private/settings/save", // Замените на реальный URL бекенда
            type: "POST",
            data: JSON.stringify(formData),
            contentType: "application/json",
            dataType: "json",
            success: function (response) {
                alert("Настройки сохранены!");
            },
            error: function (xhr, status, error) {
                alert("Ошибка при сохранении настроек: " + xhr.responseText);
            }
        });
    });
});