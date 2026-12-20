import { Component, Input, ChangeDetectionStrategy } from '@angular/core';
import { Company } from 'src/models/Company';

@Component({
    selector: 'app-shop-cta',
    templateUrl: './shop-cta.component.html',
    styleUrls: ['./shop-cta.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class ShopCtaComponent {
  @Input() company?: Company;

}
