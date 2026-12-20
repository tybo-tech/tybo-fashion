import { Component, Input, ChangeDetectionStrategy } from '@angular/core';
import { Company } from 'src/models/Company';

@Component({
    selector: 'app-shop-stat',
    templateUrl: './shop-stat.component.html',
    styleUrls: ['./shop-stat.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class ShopStatComponent {
  @Input() company?: Company;
}
