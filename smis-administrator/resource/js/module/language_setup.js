$(document).ready(function () {
    language_setup.language = function () {
        LoadSmisPage({
            page: "smis-administrator",
            action: "language_editor",
            prototype_slug: "",
            prototype_name: "",
            prototype_implement: ""
        }
        );
    }

    language_setup.back = function () {
        LoadSmisPage({
            page: "smis-administrator",
            action: "language_editor",
            prototype_slug: "",
            prototype_name: "",
            prototype_implement: ""
        }
        );
    }
});