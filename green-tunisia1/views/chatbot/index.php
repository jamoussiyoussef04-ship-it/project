<?php
$pageStylesheet = '/assets/css/chatbot.css';
$pageScript = '/assets/js/chatbot.js';
require __DIR__ . '/../layout/front_header.php';
?>
<section class="green-ai-shell" id="green-ai" data-csrf-token="<?= e($csrfToken) ?>">
    <header class="green-ai-heading">
        <div class="green-ai-brand">
            <span class="green-ai-logo" aria-hidden="true"><i class="bi bi-leaf-fill"></i></span>
            <div>
                <span class="green-ai-eyebrow">GREEN TUNISIA · IA ENVIRONNEMENTALE</span>
                <h1>GREEN AI</h1>
                <p>Votre compagnon pour comprendre et protéger l’environnement tunisien.</p>
            </div>
        </div>
        <button class="green-ai-new-chat" id="green-ai-new-chat" type="button">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Nouvelle conversation</span>
        </button>
    </header>

    <div class="green-ai-layout">
        <aside class="green-ai-history" aria-label="Historique des conversations">
            <div class="green-ai-history-heading">
                <i class="bi bi-clock-history" aria-hidden="true"></i>
                <h2>Historique</h2>
            </div>
            <div class="green-ai-history-list" id="green-ai-history-list" aria-live="polite">
                <p class="green-ai-history-empty">Chargement des conversations…</p>
            </div>
        </aside>
        <section class="green-ai-panel" aria-label="Conversation avec GREEN AI">
            <div class="green-ai-messages" id="green-ai-messages" role="log" aria-live="polite" aria-relevant="additions text">
                <div class="green-ai-welcome" id="green-ai-welcome">
                    <span class="green-ai-welcome-icon" aria-hidden="true"><i class="bi bi-globe-americas"></i></span>
                    <h2>Bonjour ! أنا GREEN AI</h2>
                    <p>Posez-moi vos questions sur la nature, le climat et les gestes écologiques en Tunisie.</p>
                    <div class="green-ai-suggestions" aria-label="Questions suggérées">
                        <button type="button" class="green-ai-suggestion">Comment économiser l’eau à la maison ?</button>
                        <button type="button" class="green-ai-suggestion">What are the main threats to Tunisia’s biodiversity?</button>
                        <button type="button" class="green-ai-suggestion" dir="rtl">كيف نحدّ من النفايات البلاستيكية؟</button>
                    </div>
                </div>
            </div>
            <div class="green-ai-error" id="green-ai-error" role="alert" hidden></div>
            <form class="green-ai-composer" id="green-ai-form">
                <label class="visually-hidden" for="green-ai-input">Votre message à GREEN AI</label>
                <textarea id="green-ai-input" name="message" rows="1" maxlength="2000" dir="auto" placeholder="Écrivez votre message… / اكتب رسالتك…" required></textarea>
                <div class="green-ai-composer-footer">
                    <span>Français · العربية · English</span>
                    <button class="green-ai-send" id="green-ai-send" type="submit" aria-label="Envoyer le message">
                        <i class="bi bi-arrow-up" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
            <p class="green-ai-disclaimer">GREEN AI peut se tromper. Vérifiez les informations importantes.</p>
        </section>
    </div>
</section>
<?php require __DIR__ . '/../layout/front_footer.php'; ?>
