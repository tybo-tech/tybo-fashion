import { Component, Input, ChangeDetectionStrategy } from '@angular/core';
import { Company } from 'src/models/Company';

@Component({
    selector: 'app-about-shop',
    templateUrl: './about-shop.component.html',
    styleUrls: ['./about-shop.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class AboutShopComponent {
  @Input() company?: Company;

}
