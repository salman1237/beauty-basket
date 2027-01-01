const $status = $("#order-status");
let savedStatus = $status.val();

$status.on("change", (e) => {
    const status = e.currentTarget.value;

    $.ajax({
        type: "PUT",
        url: route("admin.orders.status.update", e.currentTarget.dataset.id),
        data: { status },
        success: (message) => {
            savedStatus = status;
            success(message);
        },
        error: (xhr) => {
            $status.val(savedStatus);
            error(xhr.responseJSON.message);
        },
    });
});
