import { Component, Input, ChangeDetectionStrategy } from '@angular/core';
import { Product } from 'src/models/Product';

@Component({
    selector: 'app-product-slider',
    templateUrl: './product-slider.component.html',
    styleUrls: ['./product-slider.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class ProductSliderComponent {
  @Input() images: string[] = [];
}
