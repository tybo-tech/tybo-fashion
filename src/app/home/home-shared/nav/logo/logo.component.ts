import { Component, ChangeDetectionStrategy } from '@angular/core';

@Component({
    selector: 'app-logo',
    templateUrl: './logo.component.html',
    styleUrls: ['./logo.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class LogoComponent {
// logo = 'assets/images/main-logo.png'
logo = `http://files.tybofashion.co.za/site/tybo-fashion-logo.png`
}
