import { Component, Input, ChangeDetectionStrategy } from '@angular/core';

@Component({
    selector: 'app-order-list-images',
    templateUrl: './order-list-images.component.html',
    styleUrls: ['./order-list-images.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class OrderListImagesComponent {
  @Input() imageUrls: string[] = [];

  constructor() {}

  ngOnInit(): void {}
}
