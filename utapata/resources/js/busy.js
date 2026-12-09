/**
 * Anti double clic.
 *
 * Sur un téléphone lent, la page suivante peut mettre plusieurs secondes à arriver : on croit
 * que le clic n'a pas marché et on recommence, ce qui envoie plusieurs fois le même formulaire
 * (et déclenche la limite « trop de requêtes »). Dès le premier clic :
 *  - un formulaire envoyé bloque tous ses boutons, avec une roue sur le bouton utilisé ;
 *  - un lien marqué `data-busy` (Détails, Ajouter une pharmacie…) ne réagit plus.
 * Tout se débloque au retour arrière (page restaurée) ou, par sécurité, après 20 secondes.
 */

const BUSY_CLASS = 'is-busy';
const SAFETY_RESET_MS = 20000;

function setBusy(element) {
    element.classList.add(BUSY_CLASS);
    element.setAttribute('aria-busy', 'true');
}

function clearBusy(element) {
    element.classList.remove(BUSY_CLASS);
    element.removeAttribute('aria-busy');
}

function submitButtons(form) {
    return form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]');
}

function unlockForm(form) {
    delete form.dataset.submitting;
    submitButtons(form).forEach((button) => {
        button.disabled = false;
        clearBusy(button);
    });
}

function unlockLink(link) {
    clearBusy(link);
    link.removeAttribute('aria-disabled');
}

/**
 * Le bouton qui portera la roue : celui qui a été utilisé s'il est visible, sinon (touche Entrée,
 * bouton par défaut caché) le dernier bouton visible du formulaire.
 */
function visibleSubmitter(form, submitter) {
    if (submitter && submitter.offsetParent !== null) {
        return submitter;
    }

    return [...submitButtons(form)].reverse().find((button) => button.offsetParent !== null) ?? null;
}

function onSubmit(event) {
    const form = event.target;

    // Un autre script (validation…) a annulé l'envoi : ne rien bloquer.
    if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
        return;
    }

    if (form.dataset.submitting === '1') {
        event.preventDefault();

        return;
    }

    form.dataset.submitting = '1';
    const busyButton = visibleSubmitter(form, event.submitter);

    // Attendre la fin de l'événement : un bouton désactivé trop tôt n'enverrait pas sa valeur
    // (par exemple « créer quand même » sur l'écran des doublons).
    setTimeout(() => {
        submitButtons(form).forEach((button) => {
            button.disabled = true;
        });

        if (busyButton) {
            setBusy(busyButton);
        }
    });

    setTimeout(() => unlockForm(form), SAFETY_RESET_MS);
}

function onClick(event) {
    const link = event.target instanceof Element ? event.target.closest('a[data-busy]') : null;

    // Ouverture dans un nouvel onglet (Ctrl, Cmd, clic du milieu…) : la page reste utilisable.
    if (!link || event.defaultPrevented || event.button !== 0
        || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
        return;
    }

    if (link.classList.contains(BUSY_CLASS)) {
        event.preventDefault();

        return;
    }

    setBusy(link);
    link.setAttribute('aria-disabled', 'true');
    setTimeout(() => unlockLink(link), SAFETY_RESET_MS);
}

function unlockEverything() {
    document.querySelectorAll('form[data-submitting]').forEach(unlockForm);
    document.querySelectorAll(`a.${BUSY_CLASS}`).forEach(unlockLink);
}

export function preventDoubleClicks() {
    document.addEventListener('submit', onSubmit);
    document.addEventListener('click', onClick);

    // Retour arrière : le navigateur peut réafficher la page telle qu'on l'a quittée, boutons bloqués.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            unlockEverything();
        }
    });
}
