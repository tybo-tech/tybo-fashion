import { Component, Input, ChangeDetectionStrategy } from '@angular/core';
import { Product } from 'src/models/Product';

@Component({
    selector: 'app-product-bread',
    templateUrl: './product-bread.component.html',
    styleUrls: ['./product-bread.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class ProductBreadComponent {
@Input() product?: Product
}
