// Jauge du bandeau de campagne (snippet components/campaign-bar) : chiffres de la campagne RGive (route /rgive/<page>),
// sinon ceux du Panel déjà affichés, la page étant en cache statique
const number = new Intl.NumberFormat('fr-FR');

export function initializeCampaignBar() {
    const gauge = document.querySelector('[data-campaign-goal]');

    fetch(gauge.dataset.campaignGoal)
        .then((response) => (response.ok ? response.json() : {}))
        .catch(() => ({}))
        .then(({ contributors, goal }) => {
            if (!goal) return;
            const count = contributors ?? Number(gauge.dataset.count);
            gauge.querySelector('[data-goal-count]').textContent = number.format(count);
            gauge.querySelector('[data-goal-target]').textContent = number.format(goal);
            gauge.querySelector('[data-goal-bar]').style.width = `${Math.min(100, (count / goal) * 100)}%`;
            const meter = gauge.querySelector('[role=meter]');
            meter.setAttribute('aria-valuenow', count);
            meter.setAttribute('aria-valuemax', goal);
            gauge.hidden = false;
        });
}
