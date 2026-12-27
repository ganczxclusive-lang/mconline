document.addEventListener('DOMContentLoaded', function () {
    var platformSelect = document.getElementById('platform');
    var portInput = document.getElementById('port');
    var portDefaultText = document.getElementById('portDefaultText');

    function syncDefaultPort(forceUpdate) {
        if (!platformSelect || !portInput) return;
        var isBedrock = platformSelect.value === 'bedrock';
        var defaultPort = isBedrock ? '19132' : '25565';
        var otherDefault = isBedrock ? '25565' : '19132';

        portInput.placeholder = defaultPort;
        if (forceUpdate || !portInput.value || portInput.value === otherDefault) {
            portInput.value = defaultPort;
        }

        if (portDefaultText) {
            var label = isBedrock
                ? platformSelect.getAttribute('data-port-bedrock-label') || 'Default: 19132 (Bedrock)'
                : platformSelect.getAttribute('data-port-java-label') || 'Default: 25565';
            portDefaultText.textContent = label;
        }
    }

    if (platformSelect) {
        platformSelect.addEventListener('change', function () {
            syncDefaultPort(false);
        });
        syncDefaultPort(false);
    }
});
