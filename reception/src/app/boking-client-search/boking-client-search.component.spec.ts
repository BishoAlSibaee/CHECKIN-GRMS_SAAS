import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { BokingClientSearchComponent } from './boking-client-search.component';

describe('BokingClientSearchComponent', () => {
  let component: BokingClientSearchComponent;
  let fixture: ComponentFixture<BokingClientSearchComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ BokingClientSearchComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(BokingClientSearchComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
