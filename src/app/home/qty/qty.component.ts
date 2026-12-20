import { Component, EventEmitter, Input, Output, ChangeDetectionStrategy } from '@angular/core';

@Component({
    selector: 'app-qty',
    templateUrl: './qty.component.html',
    styleUrls: ['./qty.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class QtyComponent {
  @Input() qty: number = 1;
  @Input() max: number = 10;
  @Input() min: number = 1;
  @Input() step: number = 1;
  @Output() qtyChange = new EventEmitter<number>();

  constructor() {}

  increment() {
    if (this.qty < this.max) {
      this.qty += this.step;
      this.qtyChange.emit(this.qty);
    }
  }

  decrement() {
    if (this.qty > this.min) {
      this.qty -= this.step;
      this.qtyChange.emit(this.qty);
    }
  }

  onChange(event: any) {
    this.qty = event.target.value;
    this.qtyChange.emit(this.qty);
  }
}
