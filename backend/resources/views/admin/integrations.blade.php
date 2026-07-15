<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Developer Integrations · Asafo POS</title>
    <style>
        *{box-sizing:border-box}body{font-family:Segoe UI,sans-serif;background:#f4f5f7;margin:0;color:#111827}.top{padding:20px 5vw;background:#0b0e13}.top a{color:#facc15}.wrap{width:min(960px,92%);margin:40px auto}.card{background:white;border:1px solid #e2e8f0;border-radius:16px;padding:22px;margin:15px 0}.grid{display:grid;grid-template-columns:1fr 1fr;gap:15px}label{display:block;font-size:11px;font-weight:900;text-transform:uppercase;color:#64748b;margin:10px 0 6px}input,select{width:100%;padding:11px;border:1px solid #cbd5e1;border-radius:9px}.check{display:flex;gap:8px;align-items:center}.check input{width:auto}.button{border:0;border-radius:10px;background:#111827;color:white;padding:12px 17px;font-weight:900;cursor:pointer}.button.test{background:#2563eb}.actions{display:flex;gap:10px;flex-wrap:wrap}.flash,.error{padding:11px;border-radius:10px;margin:12px 0}.flash{background:#ecfdf5;color:#047857}.error{background:#fef2f2;color:#b91c1c}.badge{display:inline-block;background:#dcfce7;color:#166534;border-radius:999px;padding:4px 9px;font-size:12px;font-weight:800}.note{color:#64748b;font-size:13px}@media(max-width:650px){.grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
<header class="top"><a href="{{ route('backend') }}">← Backend hub</a></header>
<main class="wrap">
    <h1>Developer-only integrations</h1>
    <p>Only the Developer account can view or change this page. Saved credentials are encrypted and are never displayed again.</p>
    @if(session('status'))<div class="flash">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="error">{{ $errors->first() }}</div>@endif

    <form method="post" action="{{ route('admin.integrations.update') }}">
        @csrf @method('PUT')

        <section class="card">
            <h2>AI model</h2>
            <p class="note">The default model is changeable here by the Developer only.</p>
            <div class="grid">
                <div><label for="ai_model">OpenRouter model</label><input id="ai_model" name="ai_model" required value="{{ old('ai_model', $aiModel) }}"></div>
                <div><label for="ai_api_key">OpenRouter API key @if($secretStatus['ai']) <span class="badge">Configured</span> @endif</label><input id="ai_api_key" type="password" autocomplete="new-password" name="ai_api_key" placeholder="Leave blank to keep the protected key"></div>
            </div>
        </section>

        <section class="card">
            <div class="check"><input id="ollama_enabled" type="checkbox" name="ollama_enabled" value="1" @checked(old('ollama_enabled', $ollama['enabled']))><label for="ollama_enabled">Enable Ollama fallback</label></div>
            <p class="note">Third provider in the chain, after OpenRouter and LM Studio.</p>
            <div class="grid">
                <div><label for="ollama_endpoint">OpenAI-compatible endpoint</label><input id="ollama_endpoint" name="ollama_endpoint" required value="{{ old('ollama_endpoint', $ollama['endpoint']) }}"></div>
                <div><label for="ollama_model">Ollama model</label><input id="ollama_model" name="ollama_model" value="{{ old('ollama_model', $ollama['model']) }}" placeholder="Leave blank to auto-detect"></div>
                <div><label for="ollama_api_key">Optional API key @if($secretStatus['ollama']) <span class="badge">Configured</span> @endif</label><input id="ollama_api_key" type="password" autocomplete="new-password" name="ollama_api_key" placeholder="Usually blank for local Ollama"></div>
            </div>
        </section>

        <section class="card">
            <div class="check"><input id="llama_cpp_enabled" type="checkbox" name="llama_cpp_enabled" value="1" @checked(old('llama_cpp_enabled', $llamaCpp['enabled']))><label for="llama_cpp_enabled">Enable llama.cpp fallback</label></div>
            <p class="note">Final provider in the chain when every earlier provider is unavailable.</p>
            <div class="grid">
                <div><label for="llama_cpp_endpoint">OpenAI-compatible endpoint</label><input id="llama_cpp_endpoint" name="llama_cpp_endpoint" required value="{{ old('llama_cpp_endpoint', $llamaCpp['endpoint']) }}"></div>
                <div><label for="llama_cpp_model">llama.cpp model</label><input id="llama_cpp_model" name="llama_cpp_model" value="{{ old('llama_cpp_model', $llamaCpp['model']) }}" placeholder="Leave blank to auto-detect"></div>
                <div><label for="llama_cpp_api_key">Optional API key @if($secretStatus['llama_cpp']) <span class="badge">Configured</span> @endif</label><input id="llama_cpp_api_key" type="password" autocomplete="new-password" name="llama_cpp_api_key" placeholder="Usually blank for local llama.cpp"></div>
            </div>
        </section>

        <section class="card">
            <div class="check"><input id="lm_studio_enabled" type="checkbox" name="lm_studio_enabled" value="1" @checked(old('lm_studio_enabled', $lmStudio['enabled']))><label for="lm_studio_enabled">Enable LM Studio fallback</label></div>
            <p class="note">Used automatically when OpenRouter is unavailable. Start the LM Studio local server and load a model first.</p>
            <div class="grid">
                <div><label for="lm_studio_endpoint">OpenAI-compatible endpoint</label><input id="lm_studio_endpoint" name="lm_studio_endpoint" required value="{{ old('lm_studio_endpoint', $lmStudio['endpoint']) }}"></div>
                <div><label for="lm_studio_model">Loaded model identifier</label><input id="lm_studio_model" name="lm_studio_model" value="{{ old('lm_studio_model', $lmStudio['model']) }}" placeholder="Leave blank to auto-detect"></div>
                <div><label for="lm_studio_api_key">Optional API key @if($secretStatus['lm_studio']) <span class="badge">Configured</span> @endif</label><input id="lm_studio_api_key" type="password" autocomplete="new-password" name="lm_studio_api_key" placeholder="Usually blank for local LM Studio"></div>
            </div>
        </section>

        <section class="card">
            <div class="check"><input id="telegram" type="checkbox" name="telegram_enabled" value="1" @checked(data_get($config,'telegram.enabled', true))><label for="telegram">Enable Telegram sale alerts and Developer bot</label></div>
            <div class="grid">
                <div><label for="telegram_bot_token">Bot token @if($secretStatus['telegram']) <span class="badge">Configured</span> @endif</label><input id="telegram_bot_token" type="password" autocomplete="new-password" name="telegram_bot_token" placeholder="Leave blank to keep the protected token"></div>
                <div><label for="telegram_user_id">Authorized Developer Telegram user ID</label><input id="telegram_user_id" name="telegram_user_id" value="{{ old('telegram_user_id', data_get($config,'telegram.owner_id', config('services.telegram.owner_id'))) }}"></div>
            </div>
            <p class="note">Messages from every other Telegram user ID are ignored.</p>
        </section>

        <section class="card">
            <div class="check"><input id="expresspay_enabled" type="checkbox" name="expresspay_enabled" value="1" @checked(data_get($config,'expresspay.enabled'))><label for="expresspay_enabled">Enable ExpressPay online payments</label></div>
            <p class="note">Only switch to Live after ExpressPay approves the integration and you have a public HTTPS callback URL.</p>
            <div class="grid">
                <div><label for="expresspay_environment">Environment</label><select id="expresspay_environment" name="expresspay_environment"><option value="sandbox" @selected(data_get($config,'expresspay.environment','sandbox')==='sandbox')>Sandbox testing</option><option value="live" @selected(data_get($config,'expresspay.environment')==='live')>Live payments</option></select></div>
                <div><label for="expresspay_merchant_id">Merchant ID</label><input id="expresspay_merchant_id" name="expresspay_merchant_id" value="{{ data_get($config,'expresspay.merchant_id') }}"></div>
                <div><label for="expresspay_api_key">API key @if($secretStatus['expresspay']) <span class="badge">Configured</span> @endif</label><input id="expresspay_api_key" type="password" autocomplete="new-password" name="expresspay_api_key" placeholder="Leave blank to keep protected key"></div>
                <div><label for="expresspay_callback_base_url">Public callback base URL</label><input id="expresspay_callback_base_url" name="expresspay_callback_base_url" required value="{{ data_get($config,'expresspay.callback_base_url', config('app.url')) }}"></div>
            </div>
        </section>

        @foreach([['mcp','MCP'],['api','API'],['sms','SMS Gateway'],['a2a','A2A']] as [$key,$label])
            <section class="card">
                <div class="check"><input id="{{ $key }}" type="checkbox" name="{{ $key }}_enabled" value="1" @checked(data_get($config,"$key.enabled"))><label for="{{ $key }}">Enable {{ $label }}</label></div>
                <div class="grid">
                    @if(in_array($key,['mcp','a2a']))<div><label>Endpoint</label><input name="{{ $key }}_endpoint" value="{{ data_get($config,"$key.endpoint") }}"></div>@endif
                    @if($key==='api')<div><label>API key</label><input type="password" autocomplete="new-password" name="api_key" placeholder="Leave blank to keep protected key"></div>@endif
                    @if($key==='sms')<div><label>Provider</label><input name="sms_provider" value="{{ data_get($config,'sms.provider') }}"></div><div><label>API key</label><input type="password" autocomplete="new-password" name="sms_api_key" placeholder="Leave blank to keep protected key"></div>@endif
                    @if($key==='a2a')<div><label>A2A key</label><input type="password" autocomplete="new-password" name="a2a_key" placeholder="Leave blank to keep protected key"></div>@endif
                </div>
            </section>
        @endforeach

        <section class="card"><div class="check"><input id="cli" type="checkbox" name="cli_enabled" value="1" @checked(data_get($config,'cli.enabled'))><label for="cli">Enable restricted CLI operations</label></div></section>
        <button class="button">Save protected settings</button>
    </form>

    <section class="card">
        <h2>Connection tests</h2>
        <p class="note">Save settings before testing. The Telegram test sends a real message to the authorized Developer account.</p>
        <div class="actions">
            <form method="post" action="{{ route('admin.integrations.test-ai') }}">@csrf<button class="button test">Test AI model</button></form>
            <form method="post" action="{{ route('admin.integrations.test-lm-studio') }}">@csrf<button class="button test">Test LM Studio</button></form>
            <form method="post" action="{{ route('admin.integrations.test-ollama') }}">@csrf<button class="button test">Test Ollama</button></form>
            <form method="post" action="{{ route('admin.integrations.test-llama-cpp') }}">@csrf<button class="button test">Test llama.cpp</button></form>
            <form method="post" action="{{ route('admin.integrations.test-telegram') }}">@csrf<button class="button test">Test Telegram</button></form>
        </div>
    </section>
</main>
@include('partials.developer-footer')</body>
</html>
