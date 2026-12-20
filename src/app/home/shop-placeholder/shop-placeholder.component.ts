import { Component, Input, ChangeDetectionStrategy } from '@angular/core';

@Component({
    selector: 'app-shop-placeholder',
    templateUrl: './shop-placeholder.component.html',
    styleUrls: ['./shop-placeholder.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class ShopPlaceholderComponent {
@Input() bg = '#fab1a0'
}
