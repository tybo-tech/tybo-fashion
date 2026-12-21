import { Component, Input, ChangeDetectionStrategy } from "@angular/core";
import { Product } from "src/models/Product";

@Component({
    selector: 'app-featured-products-section',
    templateUrl: './featured-products-section.component.html',
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class FeaturedProductsSectionComponent {
  @Input() products: Product[] = [];
  @Input() heading = 'Featured Products';
  @Input() link = '';
}
