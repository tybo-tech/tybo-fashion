import { Component, ChangeDetectionStrategy } from '@angular/core';

/**
 * Compact designer pitch that sits at the bottom of the shopper homepage.
 * The full platform story lives on the dedicated /sell page.
 */
@Component({
    selector: 'app-tui-sell-cta',
    templateUrl: './tui-sell-cta.component.html',
    styleUrls: ['./tui-sell-cta.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class TuiSellCtaComponent {}
